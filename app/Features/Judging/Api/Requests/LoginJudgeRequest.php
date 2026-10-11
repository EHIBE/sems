<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Requests;

use App\Features\Judging\DTOs\LoginJudgeData;
use Illuminate\Foundation\Http\FormRequest;

final class LoginJudgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'handle' => ['required', 'string', 'max:255'],
            'pin' => ['required', 'string', 'max:255'],
        ];
    }

    public function toData(): LoginJudgeData
    {
        return new LoginJudgeData(
            $this->string('handle')->toString(),
            $this->string('pin')->toString(),
        );
    }
}
