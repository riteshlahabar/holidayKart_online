<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SmtpSettingRequest;
use App\Services\SmtpSettingService;
use Illuminate\Http\Request;

class SmtpSettingController extends Controller
{
    /**
     * @var SmtpSettingService
     */
    protected SmtpSettingService $smtpService;

    /**
     * SmtpSettingController constructor.
     *
     * @param SmtpSettingService $smtpService
     */
    public function __construct(SmtpSettingService $smtpService)
    {
        $this->smtpService = $smtpService;
    }

    /**
     * Display SMTP settings page.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $settings = $this->smtpService->getSettings();
        return view('admin.smtp.index', compact('settings'));
    }

    /**
     * Update SMTP settings.
     *
     * @param SmtpSettingRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(SmtpSettingRequest $request)
    {
        $data = $request->validated();
        $data['status'] = $request->boolean('status');

        $this->smtpService->updateSettings($data);

        return redirect()->route('admin.smtp.index')
            ->with('success', 'SMTP settings updated successfully.');
    }

    /**
     * Send test email.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function sendTest(Request $request)
    {
        $request->validate([
            'test_email' => 'required|email|max:255',
        ]);

        try {
            $this->smtpService->sendTestEmail($request->test_email);
            return back()->with('success', 'Test email sent successfully! Please check your inbox.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
