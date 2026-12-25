<?php

namespace Database\Seeders;

use App\Models\JobOpening;
use Illuminate\Database\Seeder;

/**
 * Career openings (Step 19.5), migrated from the design's JOBS array in
 * public/scripts/pages/career.js. Prototype copy — confirm before go-live. Idempotent (updateOrCreate).
 */
class JobOpeningSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->openings() as $i => $o) {
            JobOpening::updateOrCreate(['slug' => $o['id']], [
                'title' => $o['t'],
                'department' => $o['d'],
                'location' => $o['loc'],
                'type' => $o['type'],
                'experience' => $o['exp'],
                'summary' => $o['sum'],
                'responsibilities' => $o['do'],
                'requirements' => $o['need'],
                'is_open' => true,
                'sort_order' => $i,
            ]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function openings(): array
    {
        return [
            ['id' => 'ev-technician', 't' => 'EV Service Technician', 'd' => 'Service', 'loc' => 'Bardhaman', 'type' => 'Full-time', 'exp' => '1–3 yrs', 'sum' => 'Diagnose and repair motors, controllers, wiring and batteries at our service centre.', 'do' => ['Run periodic services and warranty repairs', 'Diagnose electrical faults with standard tools', 'Explain repairs clearly to riders'], 'need' => ['ITI / diploma in electrical or automobile', 'Two-wheeler workshop experience', 'Willing to learn EV systems']],
            ['id' => 'sales-exec', 't' => 'Showroom Sales Executive', 'd' => 'Sales', 'loc' => 'Ghaziabad', 'type' => 'Full-time', 'exp' => '0–2 yrs', 'sum' => 'Help walk-in customers find the right scooter, run test rides and close sales.', 'do' => ['Greet, guide and demo scooters', 'Run test rides and follow up leads', 'Handle finance and delivery paperwork'], 'need' => ['Good Hindi; basic English', 'Friendly, target-minded', 'Two-wheeler licence']],
            ['id' => 'dealer-dev', 't' => 'Dealer Development Manager', 'd' => 'Sales', 'loc' => 'Kolkata · travel', 'type' => 'Full-time', 'exp' => '4–8 yrs', 'sum' => 'Find, onboard and grow dealers across eastern India.', 'do' => ['Scout markets and evaluate dealer sites', 'Onboard and train new dealers', 'Own regional sales targets'], 'need' => ['Auto or consumer-durables dealer network experience', 'Comfortable with frequent travel', 'Hindi, Bengali and English']],
            ['id' => 'battery-eng', 't' => 'Battery Systems Engineer', 'd' => 'Engineering', 'loc' => 'Bardhaman', 'type' => 'Full-time', 'exp' => '2–5 yrs', 'sum' => 'Test and improve Lithium-ion and Graphene packs, BMS settings and chargers.', 'do' => ['Validate packs and BMS behaviour', 'Analyse field failures', 'Work with suppliers on quality'], 'need' => ['B.E./B.Tech in Electrical or Electronics', 'Hands-on Li-ion / BMS experience', 'Data-driven testing mindset']],
            ['id' => 'qa-inspector', 't' => 'Quality Inspector — Assembly', 'd' => 'Manufacturing', 'loc' => 'Bardhaman', 'type' => 'Full-time', 'exp' => '1–4 yrs', 'sum' => 'Make sure every scooter that leaves the line is right first time.', 'do' => ['Inspect assembly at each station', 'Run pre-delivery checks', 'Log and close quality issues'], 'need' => ['Diploma in mechanical or electrical', 'Assembly-line QC experience', 'Attention to detail']],
            ['id' => 'digital-mkt', 't' => 'Digital Marketing Executive', 'd' => 'Marketing', 'loc' => 'Bardhaman · hybrid', 'type' => 'Full-time', 'exp' => '1–3 yrs', 'sum' => 'Run social, contests and local lead campaigns for Hazra and our dealers.', 'do' => ['Plan and post social content', 'Run Meta and Google lead campaigns', 'Report leads and cost per lead'], 'need' => ['Hands-on ads experience', 'Basic design / video editing', 'Hindi or Bengali copywriting a plus']],
            ['id' => 'support', 't' => 'Customer Support Associate', 'd' => 'Support', 'loc' => 'Bardhaman', 'type' => 'Full-time', 'exp' => '0–2 yrs', 'sum' => 'Help owners over phone and WhatsApp with service, warranty and app questions.', 'do' => ['Answer calls and WhatsApp chats', 'Book services and track tickets', 'Escalate and follow up'], 'need' => ['Hindi and Bengali; basic English', 'Patient and clear communicator', 'Comfortable with computers']],
            ['id' => 'grad-trainee', 't' => 'Graduate Engineer Trainee', 'd' => 'Engineering', 'loc' => 'Bardhaman', 'type' => 'Trainee', 'exp' => 'Fresher', 'sum' => 'A 12-month rotation across assembly, quality, service and R&D.', 'do' => ['Rotate through four teams', 'Own a small improvement project', 'Learn EV systems end to end'], 'need' => ['B.E./B.Tech 2025 or 2026 batch', 'Curious and hands-on', 'Willing to relocate']],
        ];
    }
}
