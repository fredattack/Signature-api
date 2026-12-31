<?php

namespace App\Http\Controllers;

use App\Actions\Fan\ModerateAction;
use App\Enums\PostStatus;
use App\Enums\ReportReason;
use App\Models\FanChallengeEntry;
use App\Models\FanGroup;
use App\Models\FanPost;
use App\Models\FanProfile;
use App\Models\FanReport;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The page of the person who checks the pictures and the reports. Opened by a
 * signed link that ends by itself (fans:moderate), so there is no password.
 */
class ModerationController extends Controller
{
    public function index(Request $request): View
    {
        $until = $this->until($request);

        return view('moderation.index', [
            'reports' => FanReport::with(['post.profile', 'profile', 'reporter', 'group'])->whereNull('closed_at')->oldest()->limit(50)->get(),
            'pending' => FanPost::with('profile')->where('status', PostStatus::Pending)->oldest()->limit(50)->get(),
            // The refused ones stay a while, for the fans who contest
            'wins' => FanChallengeEntry::with(['cells.post.profile', 'challenge.group', 'profile'])
                ->whereNotNull('completed_at')->whereNull('won_at')->where('completed_at', '>=', now()->subDays(60))
                ->orderByRaw('refused_at is not null')->oldest('completed_at')->limit(50)->get(),
            'suspended' => FanProfile::whereNotNull('suspended_at')->latest('suspended_at')->limit(50)->get(),
            'reasons' => ReportReason::choices(),
            'image' => fn (FanPost $post) => URL::temporarySignedRoute('moderation.image', $until, ['id' => $post->id], false),
            'decide' => URL::temporarySignedRoute('moderation.decide', $until, absolute: false),
        ]);
    }

    public function image(string $id): StreamedResponse
    {
        $path = FanPost::findOrFail($id)->image_path;
        abort_unless(Storage::exists($path), 404);

        return Storage::response($path, headers: ['Cache-Control' => 'private, no-store']);
    }

    public function decide(Request $request, ModerateAction $moderate): RedirectResponse
    {
        $request->validate([
            'decision' => ['required', 'in:keep,remove,suspend,reinstate,dismiss,close_group,confirm_win,refuse_win'],
            'id' => ['required', 'uuid'],
            'reason' => ['nullable', 'required_if:decision,remove,suspend,close_group', Rule::in(ReportReason::choices())],
        ]);
        $id = $request->string('id')->toString();
        $reason = ReportReason::tryFrom($request->string('reason')->toString()) ?? ReportReason::Other;

        match ($request->string('decision')->toString()) {
            'keep' => $moderate->keep(FanPost::findOrFail($id)),
            'remove' => $moderate->remove(FanPost::findOrFail($id), $reason),
            'suspend' => $moderate->suspend(FanProfile::findOrFail($id), $reason),
            'reinstate' => $moderate->reinstate(FanProfile::findOrFail($id)),
            'close_group' => $moderate->closeGroup(FanGroup::findOrFail($id), $reason),
            'confirm_win' => $moderate->confirmWin(FanChallengeEntry::findOrFail($id)),
            'refuse_win' => $moderate->refuseWin(FanChallengeEntry::findOrFail($id)),
            default => $moderate->dismiss(FanReport::findOrFail($id)),
        };

        return redirect(URL::temporarySignedRoute('moderation', $this->until($request), absolute: false));
    }

    /** The links of the page end with the one that opened it. */
    private function until(Request $request): DateTimeInterface
    {
        return now()->setTimestamp($request->integer('expires'));
    }
}
