<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Ticket;
use App\Notifications\GeneralNotification;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $tickets = Ticket::with(['user', 'course', 'assignee'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->department, fn ($q, $d) => $q->where('department', $d))
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->latest('last_reply_at')->paginate(30)->withQueryString();

        return view('admin.support.index', compact('tickets'));
    }

    public function show(Ticket $ticket)
    {
        $ticket->load(['user', 'replies.user', 'course']);
        $staff = \App\Admin\Resources\CourseResource::staffOptions();

        return view('admin.support.show', compact('ticket', 'staff'));
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['body' => 'required|max:5000']);
        $ticket->replies()->create(['user_id' => $request->user()->id, 'body' => $data['body'], 'is_staff' => true]);
        $ticket->update(['status' => 'answered', 'last_reply_at' => now()]);
        $ticket->user->notify(new GeneralNotification(
            'رد جديد على تذكرتك',
            'تم الرد على تذكرة الدعم: '.$ticket->subject,
            route('student.support.show', $ticket),
            ['database', 'mail'],
        ));

        return back()->with('success', 'تم إرسال الرد.');
    }

    public function status(Request $request, Ticket $ticket)
    {
        $ticket->update($request->validate([
            'status' => 'required|in:open,answered,closed',
            'assigned_to' => 'nullable|exists:users,id',
        ]));

        return back()->with('success', 'تم التحديث.');
    }

    public function messages()
    {
        return view('admin.support.messages', ['messages' => ContactMessage::latest()->paginate(30)]);
    }

    public function message(ContactMessage $message)
    {
        $message->update(['read_at' => $message->read_at ?? now()]);

        return view('admin.support.message', compact('message'));
    }
}
