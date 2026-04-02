<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MeetingController extends Controller
{
    public function index(Request $request)
    {
        $updates = $request->session()->get('team_updates', []);
        $result = $request->session()->get('meeting_result', null);

        return view('meeting', compact('updates', 'result'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:100',
            'date'     => 'required|date',
            'today'    => 'required|string|max:1000',
            'planning' => 'required|string|max:1000',
            'blockers' => 'nullable|string|max:1000',
        ]);

        $updates = $request->session()->get('team_updates', []);

        $updates[] = [
            'id'        => uniqid(),
            'name'      => $request->input('name'),
            'date'      => $request->input('date'),
            'today'     => $request->input('today'),
            'planning'  => $request->input('planning'),
            'blockers'  => $request->input('blockers', 'None'),
            'submitted' => now()->format('H:i'),
        ];

        $request->session()->put('team_updates', $updates);
        $request->session()->put('last_name', $request->input('name'));
        $request->session()->forget('meeting_result');

        return redirect()->route('meeting.index')->with('success', 'Update submitted successfully!');
    }

    public function analyze(Request $request)
    {
        $all = $request->session()->get('team_updates', []);

        if (empty($all)) {
            return redirect()->route('meeting.index')->with('error', 'No team updates to analyze.');
        }

        // Filter to selected IDs when provided, otherwise use all
        $selectedIds = array_filter($request->input('selected_ids', []));
        $updates = !empty($selectedIds)
            ? array_values(array_filter($all, fn($u) => in_array($u['id'], $selectedIds)))
            : $all;

        if (empty($updates)) {
            return redirect()->route('meeting.index')->with('error', 'No updates matched the selection.');
        }

        $prompt = $this->buildPrompt($updates);

        $apiKey = config('services.anthropic.key');

        if (empty($apiKey)) {
            return redirect()->route('meeting.index')->with('error', 'Anthropic API key is not configured. Please set ANTHROPIC_API_KEY in your .env file.');
        }

        $response = Http::withHeaders([
            'x-api-key'         => $apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model'      => 'claude-sonnet-4-6',
            'max_tokens' => 1024,
            'system'     => $this->systemPrompt(),
            'messages'   => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ]);

        if ($response->failed()) {
            return redirect()->route('meeting.index')->with('error', 'AI analysis failed: ' . $response->body());
        }

        $content = $response->json('content.0.text', '');
        $parsed  = $this->parseAiResponse($content);

        $request->session()->put('meeting_result', $parsed);

        return redirect()->route('meeting.index');
    }

    public function clear(Request $request)
    {
        $request->session()->forget(['team_updates', 'meeting_result']);

        return redirect()->route('meeting.index')->with('success', 'All updates cleared.');
    }

    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file    = $request->file('csv_file');
        $content = file_get_contents($file->getRealPath());

        if ($content === false || trim($content) === '') {
            return redirect()->route('meeting.index')->with('error', 'Cannot read the uploaded file.');
        }

        // Parse header to check if it already matches the standard format
        $handle = fopen($file->getRealPath(), 'r');
        $header = $handle ? array_map(fn($h) => strtolower(trim($h)), fgetcsv($handle) ?: []) : [];
        if ($handle) fclose($handle);

        $importMode = $request->input('import_mode', 'auto'); // template | crossplatform | auto
        $isStandard = !array_diff(['name', 'today', 'planning'], $header);

        if ($importMode === 'crossplatform') {
            $apiKey = config('services.anthropic.key');
            if (empty($apiKey)) {
                return redirect()->route('meeting.index')
                    ->with('error', 'Set ANTHROPIC_API_KEY to use Cross-platform import.');
            }
            $normalized = $this->normalizeWithAi($content);
            $mode = 'ai';
        } elseif ($importMode === 'template' || $isStandard) {
            $normalized = $this->parseStandardCsv($content);
            $mode = 'direct';
        } else {
            $apiKey = config('services.anthropic.key');
            if (empty($apiKey)) {
                return redirect()->route('meeting.index')
                    ->with('error', 'Non-standard CSV detected. Set ANTHROPIC_API_KEY to enable auto-format, or use the Template CSV tab.');
            }
            $normalized = $this->normalizeWithAi($content);
            $mode = 'ai';
        }

        if (empty($normalized)) {
            return redirect()->route('meeting.index')
                ->with('error', 'No valid rows could be extracted from the CSV.');
        }

        $updates = $request->session()->get('team_updates', []);
        foreach ($normalized as $row) {
            $updates[] = [
                'id'        => uniqid(),
                'name'      => substr($row['name'],          0, 100),
                'date'      => substr($row['date'] ?? '',    0, 20),
                'today'     => substr($row['today'],         0, 1000),
                'planning'  => substr($row['planning'],      0, 1000),
                'blockers'  => substr($row['blockers'] ?: 'None', 0, 1000),
                'submitted' => now()->format('H:i'),
            ];
        }

        $request->session()->put('team_updates', $updates);
        $request->session()->forget('meeting_result');

        $count = count($normalized);
        $label = $mode === 'ai' ? " (mapped by AI)" : "";

        return redirect()->route('meeting.index')
            ->with('success', "Imported {$count} update(s) from CSV{$label}.");
    }

    private function parseStandardCsv(string $content): array
    {
        $handle  = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $header = array_map(fn($h) => strtolower(trim($h)), fgetcsv($handle) ?: []);
        $rows   = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (empty(array_filter($row))) continue;

            $count = count($header);
            $data  = array_combine($header, array_pad(array_slice($row, 0, $count), $count, ''));

            $name     = trim($data['name']     ?? '');
            $today    = trim($data['today']    ?? '');
            $planning = trim($data['planning'] ?? '');
            $blockers = trim($data['blockers'] ?? '');

            if ($name === '' || $today === '' || $planning === '') continue;

            $rows[] = [
                'name'     => $name,
                'date'     => trim($data['date'] ?? ''),
                'today'    => $today,
                'planning' => $planning,
                'blockers' => $blockers,
            ];
        }

        fclose($handle);
        return $rows;
    }

    private function normalizeWithAi(string $csvContent): array
    {
        // Cap at 60 lines to stay within token limits
        $lines   = explode("\n", trim($csvContent));
        $capped  = implode("\n", array_slice($lines, 0, 61));

        $response = Http::withHeaders([
            'x-api-key'         => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->timeout(30)->post('https://api.anthropic.com/v1/messages', [
            'model'      => 'claude-haiku-4-5-20251001',
            'max_tokens' => 2048,
            'system'     => <<<'SYS'
You convert any CSV data into daily standup updates.
Analyze the CSV columns and map them into this format for each person/row:
- name: who the row belongs to (person, author, assignee, owner)
- date: the date of the work entry (YYYY-MM-DD format if available, else empty string)
- today: what they are working on / have done (tasks, commits, features, status)
- planning: what comes next (next steps, planned work, roadmap items)
- blockers: any issues, dependencies, or impediments (if none, use "None")

Rules:
- If multiple rows belong to the same person, merge them into one entry
- Infer context from column names and values
- Ignore metadata columns (ids, hashes, dates, statuses like "Done")
- Output ONLY a JSON array, no explanation

[{"name":"...","date":"...","today":"...","planning":"...","blockers":"..."}]
SYS,
            'messages' => [[
                'role'    => 'user',
                'content' => "Convert this CSV into standup updates:\n\n{$capped}",
            ]],
        ]);

        if ($response->failed()) return [];

        $raw  = $response->json('content.0.text', '');
        $json = preg_replace('/```(?:json)?\s*([\s\S]*?)\s*```/', '$1', $raw);
        $data = json_decode(trim($json), true);

        if (!is_array($data)) return [];

        return array_filter(array_map(fn($r) => [
            'name'     => trim($r['name']     ?? ''),
            'date'     => trim($r['date']     ?? ''),
            'today'    => trim($r['today']    ?? ''),
            'planning' => trim($r['planning'] ?? ''),
            'blockers' => trim($r['blockers'] ?? 'None'),
        ], $data), fn($r) => $r['name'] !== '' && $r['today'] !== '');
    }

    public function downloadTemplate()
    {
        $today = now()->toDateString();
        $rows = [
            ['name', 'date', 'today', 'planning', 'blockers'],
            ['Alice', $today, 'Working on login flow and UI polish', 'Deploy to staging, write unit tests', 'None'],
            ['Bob',   $today, 'Code review for PR #12, API docs',   'Finish payment integration',          'Waiting for Stripe credentials'],
            ['Carol', $today, 'Fixing dashboard chart bug',         'Sync with design team on new layout', 'Need design approval'],
        ];

        $output = fopen('php://temp', 'w');
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="team-updates-template.csv"',
        ]);
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
You are a Meeting Efficiency Enforcer. Analyze team updates and decide if a meeting is needed.

Rules:
- Meeting ONLY if: shared blockers, dependencies, or conflicts exist
- Be strict — default to async
- Score 0-30 = no meeting, 31-70 = borderline, 71-100 = meeting needed

Output ONLY valid JSON. Be extremely concise — use short phrases, no sentences.

{
  "meeting_needed": true or false,
  "justification_score": 0-100,
  "agenda": [
    {"item": "verb + topic, max 6 words", "priority": "high|medium|low"}
  ],
  "participants": ["First name only"],
  "expected_outcome": "one short phrase, max 10 words",
  "duration_minutes": number or 0,
  "async_actions": ["action: owner, max 8 words each"],
  "summary": "max 15 words"
}

Priority rules: "high" = blocks others or time-sensitive, "medium" = important but not blocking, "low" = nice to discuss.
Order agenda from high to low priority.
PROMPT;
    }

    private function buildPrompt(array $updates): string
    {
        $lines = ["Here are the team daily updates:\n"];

        foreach ($updates as $i => $u) {
            $lines[] = "--- Team Member " . ($i + 1) . " ---";
            $lines[] = "Name: {$u['name']}";
            if (!empty($u['date'])) $lines[] = "Date: {$u['date']}";
            $lines[] = "Today's Work: {$u['today']}";
            $lines[] = "Planning: {$u['planning']}";
            $lines[] = "Blockers: {$u['blockers']}";
            $lines[] = "";
        }

        $lines[] = "Based on these updates, determine if a meeting is necessary and respond in the required JSON format.";

        return implode("\n", $lines);
    }

    private function parseAiResponse(string $raw): array
    {
        // Strip markdown code fences if present
        $json = preg_replace('/```(?:json)?\s*([\s\S]*?)\s*```/', '$1', $raw);
        $json = trim($json);

        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            // Fallback: return raw content wrapped
            return [
                'meeting_needed'      => null,
                'justification_score' => null,
                'agenda'              => [],
                'participants'        => [],
                'expected_outcome'    => '',
                'duration_minutes'    => 0,
                'async_actions'       => [],
                'summary'             => $raw,
                'parse_error'         => true,
            ];
        }

        // Normalise agenda — accept both old string format and new object format
        if (!empty($data['agenda'])) {
            $data['agenda'] = array_map(function ($entry) {
                if (is_string($entry)) {
                    return ['item' => $entry, 'priority' => 'medium'];
                }
                return [
                    'item'     => $entry['item']     ?? '',
                    'priority' => $entry['priority'] ?? 'medium',
                ];
            }, $data['agenda']);
        }

        return array_merge([
            'meeting_needed'      => false,
            'justification_score' => 0,
            'agenda'              => [],
            'participants'        => [],
            'expected_outcome'    => '',
            'duration_minutes'    => 0,
            'async_actions'       => [],
            'summary'             => '',
            'parse_error'         => false,
        ], $data);
    }
}
