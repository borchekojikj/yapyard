<?php

namespace App\Http\Requests;

use App\Models\Discussion;

class UpdateDiscussionRequest extends CreateDiscussionRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', Discussion::findOrFail($this->route('id')));
    }

    /**
     * A new photo is only needed when the current one is not kept.
     *
     * @return array<int, string>
     */
    protected function photoRules(): array
    {
        return ['exclude_with:keep_photo', ...parent::photoRules()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['photo.required' => 'Choose a new photo or keep the current one.'] + parent::messages();
    }
}
