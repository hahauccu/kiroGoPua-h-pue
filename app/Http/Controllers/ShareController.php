<?php

namespace App\Http\Controllers;

use App\Domain\Poems\PoemCatalog;
use App\Domain\Ritual\InvalidRitualAction;
use App\Http\Requests\ShareReadingRequest;
use App\Models\Reading;
use App\Support\RitualSession;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Shared links (share-link spec). Stick, set and time come only from the
 * server-side session; the request contributes nothing but a name (SHARE-REQ-004).
 */
class ShareController extends Controller
{
    private const SHARE_KEY = 'ritual_share';

    public function store(ShareReadingRequest $request, RitualSession $ritual): JsonResponse
    {
        $state = $ritual->get();
        $stick = $state->revealableStick() ?? throw InvalidRitualAction::for('share a reading', $state->phase);
        $confirmedAt = $state->confirmedAt ?? throw InvalidRitualAction::for('share a reading', $state->phase);

        // SHARE-REQ-005: one record per confirmed round.
        $round = $stick->number.'@'.$confirmedAt->format(DATE_ATOM);
        $saved = $request->session()->get(self::SHARE_KEY);
        $existing = is_array($saved) && ($saved['round'] ?? null) === $round
            ? Reading::where('public_id', $saved['public_id'] ?? '')->first()
            : null;

        $reading = $existing ?? new Reading([
            'set' => PoemCatalog::DEFAULT_SET,
            'stick_number' => $stick->number,
            'confirmed_at' => $confirmedAt,
        ]);
        $reading->name = $request->name();
        $reading->save();

        $request->session()->put(self::SHARE_KEY, ['round' => $round, 'public_id' => $reading->public_id]);

        return response()->json([
            'id' => $reading->public_id,
            'url' => route('readings.show', $reading),
        ], $existing === null ? 201 : 200);
    }

    public function show(Reading $reading, PoemCatalog $catalog): View
    {
        return view('readings.show', [
            'reading' => $reading,
            'poem' => $catalog->poem($reading->stick_number, $reading->set),
        ]);
    }
}
