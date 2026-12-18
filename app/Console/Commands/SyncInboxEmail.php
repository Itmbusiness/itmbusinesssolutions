<?php

namespace App\Console\Commands;

use App\Support\Inbox\IngestMessage;
use App\Support\Integrations\IntegrationStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use IMAP\Connection;
use Throwable;

class SyncInboxEmail extends Command
{
    protected $signature = 'inbox:sync-email';

    protected $description = 'Read new messages from the configured cPanel IMAP mailbox';

    public function handle(IngestMessage $ingest, IntegrationStore $integrations): int
    {
        $emailConfig = $integrations->emailInboxConfig();
        $host = $emailConfig['imap_host'];
        $user = $emailConfig['imap_user'];
        $password = $emailConfig['imap_password'];
        if ($host === '' || $user === '' || $password === '') {
            $this->warn('IMAP mailbox is not configured.');

            return self::SUCCESS;
        }
        if (! extension_loaded('imap')) {
            $this->error('The PHP IMAP extension must be enabled for the scheduled mailbox sync.');

            return self::FAILURE;
        }

        $state = DB::table('inbox_sync_states')->where('channel', 'email')->first();
        try {
            $mailbox = '{'.$host.':'.$emailConfig['imap_port'].'/imap/ssl/validate-cert}INBOX';
            $stream = @imap_open($mailbox, $user, $password, OP_READONLY, 1);
            if ($stream === false) {
                throw new \RuntimeException('IMAP connection failed: '.(imap_last_error() ?: 'unknown error'));
            }
            try {
                $status = imap_status($stream, $mailbox, SA_UIDVALIDITY);
                if ($status === false) {
                    throw new \RuntimeException('Could not read IMAP mailbox UIDVALIDITY.');
                }
                $validity = (string) $status->uidvalidity;
                [$lastValidity, $lastUid] = array_pad(explode(':', (string) ($state->cursor ?? ''), 2), 2, '0');
                $lastUid = $lastValidity === $validity ? (int) $lastUid : 0;
                $allUids = imap_search($stream, 'ALL', SE_UID) ?: [];
                $uids = array_values(array_filter($allUids, static fn (int $uid): bool => $uid > $lastUid));
                sort($uids, SORT_NUMERIC);
                foreach ($uids as $uid) {
                    $number = imap_msgno($stream, $uid);
                    if ($number === 0) {
                        throw new \RuntimeException('Could not resolve IMAP UID '.$uid);
                    }
                    $header = imap_headerinfo($stream, $number);
                    if ($header === false) {
                        throw new \RuntimeException('Could not read headers for IMAP UID '.$uid);
                    }
                    $from = $header->from[0] ?? null;
                    $email = $from ? strtolower(($from->mailbox ?? '').'@'.($from->host ?? '')) : '';
                    $ownAddress = strtolower($emailConfig['address']);
                    if (filter_var($email, FILTER_VALIDATE_EMAIL) && $email !== $ownAddress) {
                        $body = $this->plainBody($stream, $uid);
                        $name = isset($from->personal) ? imap_utf8($from->personal) : null;
                        $subject = isset($header->subject) ? imap_utf8($header->subject) : null;
                        $ingest->inbound('email', $email, 'imap:'.$validity.':'.$uid, $body, $name, $email, subject: $subject);
                    }
                    $lastUid = $uid;
                    DB::table('inbox_sync_states')->updateOrInsert(['channel' => 'email'], [
                        'cursor' => $validity.':'.$lastUid, 'last_success_at' => now(), 'last_error' => null, 'updated_at' => now(),
                    ]);
                }
            } finally {
                imap_close($stream);
            }
        } catch (Throwable $exception) {
            DB::table('inbox_sync_states')->updateOrInsert(['channel' => 'email'], [
                'last_error' => $exception->getMessage(), 'updated_at' => now(),
            ]);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function plainBody(Connection $stream, int $uid): string
    {
        $structure = imap_fetchstructure($stream, $uid, FT_UID);
        if ($structure === false) {
            throw new \RuntimeException('Could not read message structure for UID '.$uid);
        }

        $match = $this->findBodyPart($structure, 'plain') ?? $this->findBodyPart($structure, 'html');
        if ($match !== null) {
            [$section, $part] = $match;
        } else {
            $section = isset($structure->parts) ? '1' : '';
            $part = $structure;
        }

        $raw = $section === ''
            ? imap_body($stream, $uid, FT_UID | FT_PEEK)
            : imap_fetchbody($stream, $uid, $section, FT_UID | FT_PEEK);
        if ($raw === false) {
            throw new \RuntimeException('Could not read message body for UID '.$uid);
        }

        $decoded = match ($part->encoding ?? 0) {
            3 => base64_decode($raw, true) ?: '',
            4 => quoted_printable_decode($raw),
            default => $raw,
        };

        $text = strtolower((string) ($part->subtype ?? '')) === 'html'
            ? html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $decoded) ?? $decoded), ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : $decoded;

        return mb_substr(trim($text), 0, 20000) ?: '[No plain text body]';
    }

    /**
     * Recursively locate the first text/{$subtype} MIME part and return its IMAP section path.
     *
     * @return array{0: string, 1: object}|null
     */
    private function findBodyPart(object $structure, string $subtype, string $prefix = ''): ?array
    {
        $parts = $structure->parts ?? null;
        if (! is_array($parts) || $parts === []) {
            if (($structure->type ?? null) === 0 && strtolower((string) ($structure->subtype ?? '')) === $subtype) {
                return [$prefix, $structure];
            }

            return null;
        }

        foreach ($parts as $index => $candidate) {
            if (! is_object($candidate)) {
                continue;
            }
            $section = $prefix === '' ? (string) ($index + 1) : $prefix.'.'.($index + 1);
            if (($candidate->type ?? null) === 0 && strtolower((string) ($candidate->subtype ?? '')) === $subtype) {
                return [$section, $candidate];
            }
            if (isset($candidate->parts) && is_array($candidate->parts)) {
                $nested = $this->findBodyPart($candidate, $subtype, $section);
                if ($nested !== null) {
                    return $nested;
                }
            }
        }

        return null;
    }
}
