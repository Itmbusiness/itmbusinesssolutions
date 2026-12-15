<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('articles')->insert([
            'slug' => 'example-pvt-ltd-launch-and-compliance',
            'title' => 'Example: a Zimbabwean Pvt Ltd’s first year with ITM',
            'excerpt' => 'Follow a fictional business through its written quote, bookkeeping records and filing updates in the first year.',
            'seo_title' => 'Zimbabwe Pvt Ltd first-year compliance example',
            'meta_description' => 'See an illustrative example of how a small Zimbabwean Pvt Ltd moves from an itemised quote to monthly bookkeeping, tax preparation and a compliance dashboard.',
            'body' => <<<'MARKDOWN'
This walkthrough uses a fictional business and describes the service workflow.

## The starting point

A small consulting business wants to incorporate as a Zimbabwean private limited company. The owners have one bank account, no employees and no VAT registration. They want to know who needs to do what after incorporation.

## Before registration

The owners compare the [published packages](/packages) and request an itemised written quote. The quote identifies incorporation, the Taxpayer Identification Number setup, the recurring work and any separate charges. The owners supply the requested records and approve the scope before work begins.

## A routine month

The owners share the agreed source records. ITM reconciles the bank activity and prepares the monthly reports in scope. The workspace shows which records are due and which work is underway. This is a useful place to confirm a missing item before it delays the year-end accounts.

## What a filing update looks like

An illustrative workspace entry could read **Corporate income tax return · 2027 year end · Filed · Reference: SAMPLE-ONLY**. A filed status records a submission or completed task. It does not say the authority has issued a clearance certificate or approved the outcome. ITM confirms actual deadlines and evidence for the client.

## What to do next

Compare [registration and first-year support](/packages), or [book a business consultation](/consultations) to discuss the scope if you have employees, VAT obligations or records to catch up.
MARKDOWN,
            'is_published' => true,
            'published_at' => now(),
            'position' => 30,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('articles')->where('slug', 'example-pvt-ltd-launch-and-compliance')->delete();
    }
};
