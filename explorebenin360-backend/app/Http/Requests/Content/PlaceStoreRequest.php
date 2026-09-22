<?php

namespace App\Http\Requests\Content;

use Illuminate\Foundation\Http\FormRequest;

class PlaceStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') || $this->user()?->hasRole('content-manager');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'min:3',
                'max:255',
                'regex:/^[a-zA-ZÀ-ÿ0-9\s\-\.\'\'\,\&\(\)]+$/'
            ],
            'slug' => [
                'sometimes',
                'string',
                'max:255',
                'regex:/^[a-z0-9\-]+$/',
                'unique:places,slug'
            ],
            'description' => [
                'required',
                'string',
                'min:10',
                'max:5000'
            ],
            'city' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-zA-ZÀ-ÿ\s\-\.\'\'\,]+$/'
            ],
            'category' => [
                'required',
                'string',
                'in:plage,montagne,foret,ville_historique,site_culturel,reserve_naturelle,monument,fleuve_lac'
            ],
            'lat' => [
                'required',
                'numeric',
                'between:-90,90',
                'regex:/^-?\d{1,3}\.\d{1,8}$/'
            ],
            'lng' => [
                'required',
                'numeric',
                'between:-180,180',
                'regex:/^-?\d{1,3}\.\d{1,8}$/'
            ],
            'featured_image' => [
                'sometimes',
                'string',
                'max:500'
            ],
            'gallery_images' => [
                'sometimes',
                'array',
                'max:10'
            ],
            'gallery_images.*' => [
                'string',
                'max:500'
            ],
            'opening_hours' => [
                'sometimes',
                'array',
                'max:7'
            ],
            'opening_hours.*.day' => [
                'required',
                'string',
                'in:lundi,mardi,mercredi,jeudi,vendredi,samedi,dimanche'
            ],
            'opening_hours.*.opens' => [
                'required',
                'string',
                'regex:/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/'
            ],
            'opening_hours.*.closes' => [
                'required',
                'string',
                'regex:/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/'
            ],
            'entry_fee' => [
                'sometimes',
                'numeric',
                'min:0',
                'max:999999.99'
            ],
            'website' => [
                'sometimes',
                'string',
                'max:255',
                'regex:/^https?:\/\/[a-zA-Z0-9\-\.]+\.[a-zA-Z]{2,}(\/.*)?$/'
            ],
            'phone' => [
                'sometimes',
                'string',
                'max:20',
                'regex:/^\+?[1-9]\d{1,14}$/'
            ],
            'email' => [
                'sometimes',
                'string',
                'email:filter',
                'max:255'
            ],
            'is_featured' => [
                'sometimes',
                'boolean'
            ],
            'status' => [
                'sometimes',
                'string',
                'in:draft,published,archived'
            ]
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Le titre est requis.',
            'title.min' => 'Le titre doit contenir au moins 3 caractères.',
            'title.max' => 'Le titre ne peut pas dépasser 255 caractères.',
            'title.regex' => 'Le titre contient des caractères non autorisés.',
            
            'slug.regex' => 'Le slug ne peut contenir que des lettres minuscules, chiffres et tirets.',
            'slug.unique' => 'Ce slug est déjà utilisé.',
            
            'description.required' => 'La description est requise.',
            'description.min' => 'La description doit contenir au moins 10 caractères.',
            'description.max' => 'La description ne peut pas dépasser 5000 caractères.',
            
            'city.required' => 'La ville est requise.',
            'city.max' => 'Le nom de la ville ne peut pas dépasser 100 caractères.',
            'city.regex' => 'Le nom de la ville contient des caractères non autorisés.',
            
            'category.required' => 'La catégorie est requise.',
            'category.in' => 'La catégorie sélectionnée n\'est pas valide.',
            
            'lat.required' => 'La latitude est requise.',
            'lat.between' => 'La latitude doit être entre -90 et 90.',
            'lat.regex' => 'Le format de la latitude n\'est pas valide.',
            
            'lng.required' => 'La longitude est requise.',
            'lng.between' => 'La longitude doit être entre -180 et 180.',
            'lng.regex' => 'Le format de la longitude n\'est pas valide.',
            
            'gallery_images.max' => 'Maximum 10 images dans la galerie.',
            
            'opening_hours.*.day.required' => 'Le jour est requis pour les horaires d\'ouverture.',
            'opening_hours.*.opens.regex' => 'L\'heure d\'ouverture n\'est pas valide (format HH:MM).',
            'opening_hours.*.closes.regex' => 'L\'heure de fermeture n\'est pas valide (format HH:MM).',
            
            'entry_fee.min' => 'Les frais d\'entrée ne peuvent pas être négatifs.',
            'entry_fee.max' => 'Les frais d\'entrée dépassent le montant maximum autorisé.',
            
            'website.regex' => 'L\'URL du site web n\'est pas valide.',
            
            'phone.regex' => 'Le numéro de téléphone n\'est pas valide.',
            
            'status.in' => 'Le statut sélectionné n\'est pas valide.',
        ];
    }
}