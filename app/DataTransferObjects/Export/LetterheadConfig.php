<?php

namespace App\DataTransferObjects\Export;

class LetterheadConfig
{
    public readonly ?string $logoPath;
    public readonly string $companyName;
    public readonly string $address;
    public readonly string $phone;
    public readonly string $email;
    public readonly string $website;
    public readonly array $styling;

    public function __construct(
        ?string $logoPath = null,
        string $companyName = '',
        string $address = '',
        string $phone = '',
        string $email = '',
        string $website = '',
        array $styling = []
    ) {
        $this->logoPath = $logoPath;
        $this->companyName = $companyName;
        $this->address = $address;
        $this->phone = $phone;
        $this->email = $email;
        $this->website = $website;
        $this->styling = array_merge($this->getDefaultStyling(), $styling);
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            logoPath: $data['logo_path'] ?? null,
            companyName: $data['company_name'] ?? '',
            address: $data['address'] ?? '',
            phone: $data['phone'] ?? '',
            email: $data['email'] ?? '',
            website: $data['website'] ?? '',
            styling: $data['styling'] ?? []
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'logo_path' => $this->logoPath,
            'company_name' => $this->companyName,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
            'styling' => $this->styling,
        ];
    }

    /**
     * Get default styling configuration
     */
    private function getDefaultStyling(): array
    {
        return [
            'logo_height' => 60,
            'logo_width' => 200,
            'font_size' => 10,
            'line_height' => 1.2,
            'margin_top' => 20,
            'margin_bottom' => 20,
            'text_color' => '#333333',
            'background_color' => '#ffffff',
        ];
    }

    /**
     * Get styling value
     */
    public function getStyling(string $key, mixed $default = null): mixed
    {
        return $this->styling[$key] ?? $default;
    }

    /**
     * Check if letterhead has logo
     */
    public function hasLogo(): bool
    {
        return !empty($this->logoPath) && file_exists($this->logoPath);
    }

    /**
     * Check if letterhead has complete company information
     */
    public function hasCompleteInfo(): bool
    {
        return !empty($this->companyName) && 
               (!empty($this->address) || !empty($this->phone) || !empty($this->email));
    }

    /**
     * Get formatted address block
     */
    public function getFormattedAddress(): string
    {
        $parts = array_filter([
            $this->address,
            $this->phone,
            $this->email,
            $this->website,
        ]);

        return implode(' | ', $parts);
    }

    /**
     * Get contact information as array
     */
    public function getContactInfo(): array
    {
        return array_filter([
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
        ]);
    }
}