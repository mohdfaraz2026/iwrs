<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Models\IwrsAppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SponsorPortalSettingsController extends Controller
{
  public function edit(): View
  {
    return view('iwrs.settings.sponsor-portal', [
      'settings' => iwrs_sponsor_settings(),
    ]);
  }

  public function update(Request $request): RedirectResponse
  {
    $data = $request->validate([
      'portal_label' => ['required', 'string', 'max:120'],
      'brand_name' => ['required', 'string', 'max:120'],
      'help_title' => ['required', 'string', 'max:120'],
      'technical_email' => ['nullable', 'email', 'max:255'],
      'iwrs_email' => ['nullable', 'email', 'max:255'],
      'phone' => ['nullable', 'string', 'max:40'],
      'official_website' => ['nullable', 'url', 'max:255'],
      'alternate_website' => ['nullable', 'url', 'max:255'],
      'dcf_title' => ['required', 'string', 'max:120'],
      'sponsor_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
      'dcf_document' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
    ]);

    $current = iwrs_sponsor_settings();

    if ($request->hasFile('sponsor_logo')) {
      if (! empty($current['logo_path'])) {
        Storage::disk('public')->delete($current['logo_path']);
      }

      $data['logo_path'] = $request->file('sponsor_logo')->store('iwrs-settings/sponsor', 'public');
    } else {
      $data['logo_path'] = $current['logo_path'] ?? null;
    }

    if ($request->hasFile('dcf_document')) {
      if (! empty($current['dcf_document_path']) && ! str_contains((string) $current['dcf_document_path'], 'documents/iwrs-data-correction-form.pdf')) {
        Storage::disk('public')->delete($current['dcf_document_path']);
      }

      $data['dcf_document_path'] = $request->file('dcf_document')->store('iwrs-settings/sponsor', 'public');
    } else {
      $data['dcf_document_path'] = $current['dcf_document_path'] ?? 'documents/iwrs-data-correction-form.pdf';
    }

    unset($data['sponsor_logo'], $data['dcf_document']);

    IwrsAppSetting::query()->updateOrCreate(
      ['setting_key' => 'sponsor_portal'],
      ['payload' => $data]
    );

    return back()->with('smsg', 'Sponsor portal settings updated successfully.');
  }
}
