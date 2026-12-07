<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $listingId = $this->route('listing')?->id;

        $maxImages = max(1, (int) setting('max_images_per_listing', 6));
        $maxImageKb = max(256, (int) setting('max_image_size_kb', 5120));

        return [
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'property_type_id' => ['required', 'exists:property_types,id'],
            'subtype_id' => [
                'required',
                Rule::exists('property_subtypes', 'id')
                    ->where(fn ($query) => $query->where('property_type_id', $this->input('property_type_id'))),
            ],
            'listing_type' => ['required', 'in:rent,sale,sublet,shared'],
            'price' => ['required', 'numeric', 'min:0'],
            'price_type' => ['nullable', 'in:monthly,weekly,daily,yearly,one_time,negotiable'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'balconies' => ['nullable', 'integer', 'min:0', 'max:10'],
            'floor_level' => ['nullable', 'integer'],
            'total_floors' => ['nullable', 'integer'],
            'area_sqft' => ['nullable', 'numeric', 'min:0'],
            'furnishing_status' => ['nullable', 'in:unfurnished,semi_furnished,furnished'],
            'description' => ['required', 'string', 'max:10000'],
            'description_bn' => ['nullable', 'string', 'max:10000'],
            'address' => ['required', 'string', 'max:500'],
            'division_id' => ['required', 'exists:divisions,id'],
            'district_id' => [
                'required',
                Rule::exists('districts', 'id')
                    ->where(fn ($query) => $query->where('division_id', $this->input('division_id'))),
            ],
            'area_id' => [
                'required',
                Rule::exists('areas', 'id')
                    ->where(fn ($query) => $query->where('district_id', $this->input('district_id'))),
            ],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'available_from' => ['nullable', 'date', 'after_or_equal:today'],
            'images' => ['nullable', 'array', 'max:'.$maxImages],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:'.$maxImageKb],
            // Feature flags (must match the listing_features table columns)
            'has_parking' => ['nullable', 'boolean'],
            'has_lift' => ['nullable', 'boolean'],
            'has_generator' => ['nullable', 'boolean'],
            'has_gas' => ['nullable', 'boolean'],
            'electricity_included' => ['nullable', 'boolean'],
            'water_included' => ['nullable', 'boolean'],
            'has_security' => ['nullable', 'boolean'],
            'has_cctv' => ['nullable', 'boolean'],
            'has_wifi' => ['nullable', 'boolean'],
            'is_furnished' => ['nullable', 'boolean'],
            'has_ac' => ['nullable', 'boolean'],
            'has_washing_machine' => ['nullable', 'boolean'],
            'shared_kitchen' => ['nullable', 'boolean'],
            'attached_bathroom' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        $maxImages = max(1, (int) setting('max_images_per_listing', 6));
        $maxImageKb = max(256, (int) setting('max_image_size_kb', 5120));

        return [
            'title.required' => 'Please enter a property title.',
            'property_type_id.required' => 'Please select a property type.',
            'property_type_id.exists' => 'Selected property type is invalid.',
            'listing_type.required' => 'Please select listing type (Rent/Sale/Sublet/Shared).',
            'price.required' => 'Please enter the price.',
            'price.min' => 'Price cannot be negative.',
            'description.required' => 'Please provide a property description.',
            'address.required' => 'Please enter the property address.',
            'division_id.required' => 'Please select a division.',
            'district_id.required' => 'Please select a district.',
            'images.max' => "You can upload a maximum of {$maxImages} images.",
            'images.*.image' => 'Each file must be an image.',
            'images.*.mimes' => 'Images must be JPEG, PNG, JPG, GIF, or WebP.',
            'images.*.max' => "Each image must be under {$maxImageKb}KB.",
            'available_from.after_or_equal' => 'Availability date cannot be in the past.',
        ];
    }
}
