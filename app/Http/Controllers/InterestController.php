<?php

namespace App\Http\Controllers;

use App\Services\InterestRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InterestController extends Controller
{
    public function store(Request $request, InterestRegistrationService $service): RedirectResponse
    {
        // Redirect only to an internal path we validated – never to the Referer (no open redirect).
        $back = url($service->safeSource($request->input('source'))).'#register';

        try {
            $service->handle($request);
        } catch (ValidationException $e) {
            return redirect()->to($back)->withErrors($e->errors(), 'register')->withInput($request->only('email', 'country'));
        }

        return redirect()->to($back)->with('register_status', 'success');
    }
}
