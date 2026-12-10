<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\NotifyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class NotifyRequestController extends Controller
{
    /** "Me prévenir" (a course not on sale yet) and "new dates" sign-ups. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
            'kind' => ['required', 'in:course,dates'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);

        $email = Str::lower(trim($data['email']));
        $courseId = $data['kind'] === 'course' ? ($data['course_id'] ?? null) : null;

        $notify = NotifyRequest::query()->firstOrCreate(
            ['email' => $email, 'kind' => $data['kind'], 'course_id' => $courseId],
            ['locale' => app()->getLocale()],
        );

        if ($notify->wasRecentlyCreated) {
            $what = $data['kind'] === 'dates'
                ? 'nouvelles dates du calendrier'
                : 'formation « '.(Course::query()->find($courseId)?->getTranslation('name', 'fr', false) ?? '?').' »';

            try {
                Mail::raw("Nouvelle demande « Me prévenir »\n\nE-mail : {$email}\nPour : {$what}", fn ($m) => $m
                    ->to('office.blackmilk@gmail.com')
                    ->subject('BLACK MILK · Me prévenir · '.$email));
            } catch (Throwable $e) {
                Log::warning('Notify request email failed.', ['id' => $notify->id, 'error' => $e->getMessage()]);
            }
        }

        return back()->with('success', __('Merci : nous vous écrirons dès que ce sera disponible.'));
    }
}
