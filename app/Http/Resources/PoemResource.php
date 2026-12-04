<?php

namespace App\Http\Resources;

use App\Domain\Poems\Poem;
use App\Domain\Ritual\Stick;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A published poem slip, Chinese and English together (REVL-REQ-002).
 *
 * @property Poem $resource
 */
class PoemResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $poem = $this->resource;
        $grade = $poem->grade;
        $verdict = $poem->verdict();

        return [
            'number' => $poem->number,
            'ganzhi' => $poem->ganzhi,
            'label' => (new Stick($poem->number))->label(),
            'lines' => $poem->lines,
            'variants' => $poem->variants,
            'grade' => $grade === null ? null : ['zh' => $grade->value, 'en' => $grade->english()],
            'verdict' => $verdict === null ? null : ['key' => $verdict->value, 'zh' => $verdict->zh(), 'en' => $verdict->en()],
            'translation' => $poem->translation,
            'explanation' => ['zh' => $poem->explanationZh, 'en' => $poem->explanationEn],
            'source' => $poem->source,
            'reviewed' => $poem->reviewed,
        ];
    }
}
