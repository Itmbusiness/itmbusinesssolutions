<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentTemplate;
use App\Models\GeneratedDocument;
use App\Models\Lead;
use App\Support\Documents\RenderTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentTemplateController extends Controller
{
    public function index(): View
    {
        return view('pages.admin.documents.index', [
            'templates' => DocumentTemplate::orderBy('name')->get(),
        ]);
    }

    public function edit(DocumentTemplate $template): View
    {
        return view('pages.admin.documents.edit', ['template' => $template]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
        ]);
        $template = DocumentTemplate::create([
            ...$data,
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        return to_route('admin.documents.edit', $template)->with('status', 'Template created.');
    }

    public function update(Request $request, DocumentTemplate $template): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $changed = $template->body !== $data['body'];
        $template->update([
            'name' => $data['name'],
            'body' => $data['body'],
            'is_active' => $request->boolean('is_active'),
            'version' => $template->version + ($changed ? 1 : 0),
        ]);

        return back()->with('status', 'Template saved.');
    }

    public function generate(Request $request, Lead $lead, RenderTemplate $renderer): RedirectResponse
    {
        $data = $request->validate(['template_id' => ['required', 'exists:document_templates,id']]);
        $template = DocumentTemplate::whereKey($data['template_id'])->where('is_active', true)->firstOrFail();
        $document = GeneratedDocument::create([
            'document_template_id' => $template->id,
            'lead_id' => $lead->id,
            'created_by' => $request->user()->id,
            'title' => $template->name.' · '.$lead->reference,
            'template_version' => $template->version,
            'body' => $renderer->render($template->body, $lead),
        ]);

        return to_route('admin.documents.show', $document)->with('status', 'Document generated. Review it before sharing.');
    }

    public function show(GeneratedDocument $document): View
    {
        return view('pages.admin.documents.show', ['document' => $document->load('lead')]);
    }
}
