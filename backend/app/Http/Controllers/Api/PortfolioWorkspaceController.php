<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Contact;
use App\Models\Goal;
use App\Models\Project;
use App\Models\Skill;
use App\Models\Task;
use App\Models\User;
use App\Services\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortfolioWorkspaceController extends Controller
{
    /**
     * Store a new public portfolio inquiry message in the database.
     */
    public function storeContact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:120'],
            'subject' => ['nullable', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $ownerId = User::query()->value('id');

        $contact = Contact::create([
            'user_id' => $ownerId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'company' => $validated['company'] ?? null,
            'subject' => $validated['subject'] ?? 'Portfolio Website Inquiry',
            'message' => $validated['message'],
            'status' => 'unread',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        try {
            app(TelegramBotService::class)->notifyNewContact($contact);
        } catch (\Throwable) {
            // Contact inquiry still succeeds even if Telegram notification fails
        }

        return response()->json([
            'ok' => true,
            'message' => 'Message sent successfully.',
            'contact' => $contact,
        ], 201);
    }

    /**
     * Return authenticated workspace summary metrics and inbox records.
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();

        $recentContacts = Contact::query()
            ->latest('id')
            ->limit(25)
            ->get()
            ->map(fn (Contact $contact): array => [
                'id' => $contact->id,
                'name' => $contact->name,
                'email' => $contact->email,
                'company' => $contact->company,
                'subject' => $contact->subject ?? 'Portfolio Inquiry',
                'message' => $contact->message,
                'status' => in_array($contact->status, ['unread', 'read', 'replied', 'archived'], true)
                    ? $contact->status
                    : 'unread',
                'location' => 'Submitted via API',
                'received_label' => $contact->created_at?->diffForHumans() ?? 'Just now',
            ]);

        return response()->json([
            'ok' => true,
            'user' => $user,
            'counts' => [
                'projects' => Project::query()->count(),
                'skills' => Skill::query()->count(),
                'tasks' => Task::query()->count(),
                'goals' => Goal::query()->count(),
                'contacts' => Contact::query()->count(),
                'unread_contacts' => Contact::query()->unread()->count(),
                'activity_logs' => ActivityLog::query()->count(),
            ],
            'recent_contacts' => $recentContacts,
        ]);
    }

    /**
     * Update a contact message status or admin notes.
     */
    public function updateContact(Request $request, Contact $contact): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'in:unread,read,replied,archived'],
            'admin_notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        if (isset($validated['status'])) {
            $contact->status = $validated['status'];
            if ($validated['status'] === 'read' && is_null($contact->read_at)) {
                $contact->read_at = now();
            }
            if ($validated['status'] === 'replied' && is_null($contact->replied_at)) {
                $contact->replied_at = now();
            }
        }

        if (array_key_exists('admin_notes', $validated)) {
            $contact->admin_notes = $validated['admin_notes'];
        }

        $contact->save();

        return response()->json([
            'ok' => true,
            'contact' => $contact,
        ]);
    }

    /**
     * Delete a contact message from the workspace inbox.
     */
    public function destroyContact(Contact $contact): JsonResponse
    {
        $contact->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Contact deleted.',
        ]);
    }
}
