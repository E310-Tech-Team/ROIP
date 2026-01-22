<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OutreachSessionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'initiative' => new InitiativeResource($this->whenLoaded('initiative')),
            'location' => [
                'id' => $this->location->id ?? null,
                'name' => $this->location->name ?? 'Unknown',
                'state_id' => $this->location->state_id ?? null,
            ],
            'stats' => [
                'attendance' => $this->attendance,
                'souls_saved' => $this->souls_saved,
                'rededications' => $this->rededications,
            ],
            'session_data' => $this->session_data, // Dynamic field answers
            'notes' => $this->notes,
            'created_at' => $this->created_at,
        ];
    }
}
