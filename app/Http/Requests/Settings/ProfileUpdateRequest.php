<?php
/*
Equipo: 3
Integrantes:
Gonzalez Padilla Emiliano
Gonzalez Rodarte Ricardo Fabian
Lagunas Villalobos Christofer Abraham
López Moreno Diana Gabriela
Sección: D03
Calendario: 2026B
*/

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use App\Models\Administrador;
use App\Models\Doctor;
use App\Models\EMPLEADO;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (! ($this->user() instanceof EMPLEADO || $this->user() instanceof Administrador || $this->user() instanceof Doctor) && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->user() instanceof EMPLEADO || $this->user() instanceof Administrador || $this->user() instanceof Doctor) {
            return [
                'name' => ['required', 'string', 'max:50'],
            ];
        }

        return $this->profileRules($this->user()->id);
    }
}
