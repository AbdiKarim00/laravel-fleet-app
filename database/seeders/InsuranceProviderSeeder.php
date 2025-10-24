<?php

namespace Database\Seeders;

use App\Models\InsuranceProvider;
use Illuminate\Database\Seeder;

class InsuranceProviderSeeder extends Seeder
{
    public function run(): void
    {
        $providers = [
            [
                'name' => 'Jubilee Insurance Company of Kenya',
                'code' => 'JUBILEE',
                'contact_person' => 'John Mwangi',
                'phone' => '+254-20-3276000',
                'email' => 'corporate@jubileekenya.com',
                'address' => 'Jubilee Insurance House, Wabera Street, Nairobi',
                'claims_hotline' => '+254-703-053000',
                'claims_email' => 'claims@jubileekenya.com',
                'online_portal_url' => 'https://portal.jubileekenya.com',
                'response_time_hours' => 24,
                'inspection_time_days' => 3,
                'settlement_time_days' => 21,
                'average_settlement_ratio' => 95.5,
                'average_processing_days' => 18,
                'customer_satisfaction_rating' => 4.2,
                'contract_start_date' => '2024-01-01',
                'contract_end_date' => '2026-12-31',
                'is_active' => true,
                'coverage_types' => [
                    'comprehensive',
                    'third_party',
                    'fire_and_theft',
                    'commercial_vehicle'
                ],
                'policy_terms' => [
                    'excess_amount' => 10000,
                    'maximum_claim_amount' => 5000000,
                    'coverage_territory' => 'East Africa',
                    'policy_period' => '12 months'
                ]
            ],
            [
                'name' => 'CIC Insurance Group',
                'code' => 'CIC',
                'contact_person' => 'Mary Wanjiku',
                'phone' => '+254-20-2828000',
                'email' => 'info@cic.co.ke',
                'address' => 'CIC Plaza, Mara Road, Upper Hill, Nairobi',
                'claims_hotline' => '+254-709-949000',
                'claims_email' => 'claims@cic.co.ke',
                'online_portal_url' => 'https://claims.cic.co.ke',
                'response_time_hours' => 12,
                'inspection_time_days' => 2,
                'settlement_time_days' => 14,
                'average_settlement_ratio' => 97.2,
                'average_processing_days' => 12,
                'customer_satisfaction_rating' => 4.5,
                'contract_start_date' => '2024-01-01',
                'contract_end_date' => '2025-12-31',
                'is_active' => true,
                'coverage_types' => [
                    'comprehensive',
                    'third_party',
                    'commercial_vehicle',
                    'fleet_insurance'
                ],
                'policy_terms' => [
                    'excess_amount' => 7500,
                    'maximum_claim_amount' => 10000000,
                    'coverage_territory' => 'Kenya',
                    'policy_period' => '12 months'
                ]
            ],
            [
                'name' => 'APA Insurance',
                'code' => 'APA',
                'contact_person' => 'David Kiprotich',
                'phone' => '+254-20-2750000',
                'email' => 'info@apainsurance.org',
                'address' => 'APA Centre, Hospital Road, Upper Hill, Nairobi',
                'claims_hotline' => '+254-732-142000',
                'claims_email' => 'claims@apainsurance.org',
                'online_portal_url' => 'https://online.apainsurance.org',
                'response_time_hours' => 18,
                'inspection_time_days' => 3,
                'settlement_time_days' => 28,
                'average_settlement_ratio' => 92.8,
                'average_processing_days' => 22,
                'customer_satisfaction_rating' => 4.0,
                'contract_start_date' => '2024-06-01',
                'contract_end_date' => '2026-05-31',
                'is_active' => true,
                'coverage_types' => [
                    'comprehensive',
                    'third_party',
                    'fire_and_theft'
                ],
                'policy_terms' => [
                    'excess_amount' => 12500,
                    'maximum_claim_amount' => 3000000,
                    'coverage_territory' => 'Kenya',
                    'policy_period' => '12 months'
                ]
            ],
            [
                'name' => 'ICEA LION General Insurance',
                'code' => 'ICEA',
                'contact_person' => 'Grace Mutindi',
                'phone' => '+254-20-2750000',
                'email' => 'info@icealion.com',
                'address' => 'ICEA LION Centre, Riverside Park, Nairobi',
                'claims_hotline' => '+254-711-049000',
                'claims_email' => 'claims@icealion.com',
                'online_portal_url' => 'https://portal.icealion.com',
                'response_time_hours' => 24,
                'inspection_time_days' => 4,
                'settlement_time_days' => 30,
                'average_settlement_ratio' => 89.5,
                'average_processing_days' => 25,
                'customer_satisfaction_rating' => 3.8,
                'contract_start_date' => '2023-01-01',
                'contract_end_date' => '2025-12-31',
                'is_active' => true,
                'coverage_types' => [
                    'comprehensive',
                    'third_party',
                    'commercial_vehicle'
                ],
                'policy_terms' => [
                    'excess_amount' => 15000,
                    'maximum_claim_amount' => 2500000,
                    'coverage_territory' => 'East Africa',
                    'policy_period' => '12 months'
                ]
            ],
            [
                'name' => 'Madison Insurance Company Kenya',
                'code' => 'MADISON',
                'contact_person' => 'Peter Ochieng',
                'phone' => '+254-20-2699000',
                'email' => 'info@madisongeneral.com',
                'address' => 'Madison Insurance House, Upper Hill Road, Nairobi',
                'claims_hotline' => '+254-700-626000',
                'claims_email' => 'claims@madisongeneral.com',
                'online_portal_url' => 'https://claims.madisongeneral.com',
                'response_time_hours' => 36,
                'inspection_time_days' => 5,
                'settlement_time_days' => 35,
                'average_settlement_ratio' => 88.2,
                'average_processing_days' => 28,
                'customer_satisfaction_rating' => 3.6,
                'contract_start_date' => '2024-03-01',
                'contract_end_date' => '2025-02-28',
                'is_active' => false, // Contract expired
                'coverage_types' => [
                    'comprehensive',
                    'third_party'
                ],
                'policy_terms' => [
                    'excess_amount' => 20000,
                    'maximum_claim_amount' => 2000000,
                    'coverage_territory' => 'Kenya',
                    'policy_period' => '12 months'
                ]
            ]
        ];

        foreach ($providers as $providerData) {
            InsuranceProvider::firstOrCreate(
                ['code' => $providerData['code']],
                $providerData
            );
        }
    }
}