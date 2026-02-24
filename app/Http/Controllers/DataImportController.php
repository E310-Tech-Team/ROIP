<?php

namespace App\Http\Controllers;

use App\Models\OutreachSession;
use App\Models\User;
use App\Models\Initiative;
use App\Models\Location;
use App\Models\State;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class DataImportController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', User::class);
        
        return view('data-management.import');
    }

    public function upload(Request $request)
    {
        $this->authorize('viewAny', User::class);
        
        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt|max:10240', // 10MB max
            'import_type' => 'required|in:outreach_sessions,users,locations'
        ]);
        
        $file = $request->file('import_file');
        $type = $request->input('import_type');
        
        // Process CSV
        $data = $this->parseCsv($file);
        
        if (empty($data)) {
            return back()->with('error', 'No valid data found in CSV file');
        }
        
        // Store in session for preview
        session(['import_data' => $data, 'import_type' => $type]);
        
        return redirect()->route('data-management.import.preview');
    }

    public function preview()
    {
        $this->authorize('viewAny', User::class);
        
        $data = session('import_data');
        $type = session('import_type');
        
        if (!$data) {
            return redirect()->route('data-management.import')->with('error', 'No import data found');
        }
        
        // Validate data
        $validation = $this->validateImportData($data, $type);
        
        return view('data-management.import-preview', compact('data', 'type', 'validation'));
    }

    public function execute(Request $request)
    {
        $this->authorize('viewAny', User::class);
        
        $data = session('import_data');
        $type = session('import_type');
        
        if (!$data) {
            return redirect()->route('data-management.import')->with('error', 'No import data found');
        }
        
        $imported = 0;
        $errors = [];
        
        DB::beginTransaction();
        
        try {
            foreach ($data as $index => $row) {
                try {
                    switch ($type) {
                        case 'outreach_sessions':
                            $this->importOutreachSession($row);
                            break;
                        case 'users':
                            $this->importUser($row);
                            break;
                        case 'locations':
                            $this->importLocation($row);
                            break;
                    }
                    $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Row " . ($index + 1) . ": " . $e->getMessage();
                }
            }
            
            DB::commit();
            
            // Clear session
            session()->forget(['import_data', 'import_type']);
            
            $message = "Successfully imported {$imported} records.";
            if (count($errors) > 0) {
                $message .= " " . count($errors) . " errors occurred.";
            }
            
            return redirect()->route('data-management.index')
                ->with('success', $message)
                ->with('import_errors', $errors);
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    private function parseCsv($file)
    {
        $csv = array_map('str_getcsv', file($file->getRealPath()));
        $header = array_shift($csv); // Remove header row
        
        $data = [];
        foreach ($csv as $row) {
            if (count($row) === count($header)) {
                $data[] = array_combine($header, $row);
            }
        }
        
        return $data;
    }

    private function validateImportData($data, $type)
    {
        $errors = [];
        $warnings = [];
        
        foreach ($data as $index => $row) {
            $rowNum = $index + 1;
            
            switch ($type) {
                case 'outreach_sessions':
                    $result = $this->validateOutreachSession($row, $rowNum);
                    break;
                case 'users':
                    $result = $this->validateUser($row, $rowNum);
                    break;
                case 'locations':
                    $result = $this->validateLocation($row, $rowNum);
                    break;
            }
            
            if (!empty($result['errors'])) {
                $errors = array_merge($errors, $result['errors']);
            }
            if (!empty($result['warnings'])) {
                $warnings = array_merge($warnings, $result['warnings']);
            }
        }
        
        return ['errors' => $errors, 'warnings' => $warnings];
    }

    private function validateOutreachSession($row, $rowNum)
    {
        $errors = [];
        $warnings = [];
        
        // Required fields
        if (empty($row['User Email'])) {
            $errors[] = "Row {$rowNum}: User Email is required";
        }
        if (empty($row['Initiative'])) {
            $errors[] = "Row {$rowNum}: Initiative is required";
        }
        if (empty($row['Souls Saved'])) {
            $errors[] = "Row {$rowNum}: Souls Saved is required";
        }
        
        // Data validation
        if (!empty($row['Souls Saved']) && !is_numeric($row['Souls Saved'])) {
            $errors[] = "Row {$rowNum}: Souls Saved must be a number";
        }
        
        // Check if user exists
        if (!empty($row['User Email']) && !User::where('email', $row['User Email'])->exists()) {
            $warnings[] = "Row {$rowNum}: User '{$row['User Email']}' not found - will skip this row";
        }
        
        return ['errors' => $errors, 'warnings' => $warnings];
    }

    private function validateUser($row, $rowNum)
    {
        $errors = [];
        $warnings = [];
        
        if (empty($row['Name'])) {
            $errors[] = "Row {$rowNum}: Name is required";
        }
        if (empty($row['Email'])) {
            $errors[] = "Row {$rowNum}: Email is required";
        }
        if (!empty($row['Email']) && !filter_var($row['Email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Row {$rowNum}: Invalid email format";
        }
        
        // Check for duplicates
        if (!empty($row['Email']) && User::where('email', $row['Email'])->exists()) {
            $warnings[] = "Row {$rowNum}: Email already exists - will skip";
        }
        
        return ['errors' => $errors, 'warnings' => $warnings];
    }

    private function validateLocation($row, $rowNum)
    {
        $errors = [];
        $warnings = [];
        
        if (empty($row['Name'])) {
            $errors[] = "Row {$rowNum}: Location Name is required";
        }
        if (empty($row['State'])) {
            $errors[] = "Row {$rowNum}: State is required";
        }
        
        return ['errors' => $errors, 'warnings' => $warnings];
    }

    private function importOutreachSession($row)
    {
        $user = User::where('email', $row['User Email'])->first();
        if (!$user) {
            throw new \Exception("User not found");
        }
        
        $initiative = Initiative::where('name', $row['Initiative'])->first();
        if (!$initiative) {
            throw new \Exception("Initiative not found");
        }
        
        $location = Location::where('name', $row['Location'] ?? 'Unknown')->first();
        if (!$location) {
            // Create location if it doesn't exist
            $state = State::where('name', $row['State'] ?? 'Unknown')->first();
            if (!$state) {
                $state = State::create(['name' => $row['State'] ?? 'Unknown']);
            }
            
            $location = Location::create([
                'name' => $row['Location'] ?? 'Unknown',
                'state_id' => $state->id,
                'address' => $row['Address'] ?? null,
            ]);
        }
        
        OutreachSession::create([
            'user_id' => $user->id,
            'initiative_id' => $initiative->id,
            'location_id' => $location->id,
            'report_state_id' => $location->state_id,
            'souls_saved' => (int)($row['Souls Saved'] ?? 0),
            'attendance' => (int)($row['Attendance'] ?? 0),
            'rededications' => (int)($row['Rededications'] ?? 0),
            'notes' => $row['Notes'] ?? null,
            'created_at' => !empty($row['Date']) ? Carbon::parse($row['Date']) : now(),
        ]);
    }

    private function importUser($row)
    {
        // Check if user already exists
        if (User::where('email', $row['Email'])->exists()) {
            return; // Skip duplicates
        }
        
        $state = null;
        if (!empty($row['State'])) {
            $state = State::where('name', $row['State'])->first();
        }
        
        User::create([
            'name' => $row['Name'],
            'email' => $row['Email'],
            'phone' => $row['Phone'] ?? null,
            'state_id' => $state?->id,
            'password' => bcrypt('password'), // Default password
            'email_verified_at' => now(),
        ]);
    }

    private function importLocation($row)
    {
        $state = State::where('name', $row['State'])->first();
        if (!$state) {
            $state = State::create(['name' => $row['State']]);
        }
        
        Location::create([
            'name' => $row['Name'],
            'state_id' => $state->id,
            'address' => $row['Address'] ?? null,
            'type' => $row['Type'] ?? null,
        ]);
    }
}
