<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        return view('student.support.index', ['tickets' => $request->user()->tickets()->latest()->get()]);
    }

    public function create(Request $request)
    {
        return view('student.support.create', ['courses' => $request->user()->courses()->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'department' => 'required|in:'.implode(',', array_keys(Ticket::DEPARTMENTS)),
            'course_id' => 'nullable|exists:courses,id',
            'subject' => 'required|max:255',
            'body' => 'required|max:5000',
            'attachment' => 'nullable|file|max:8192|mimes:jpg,jpeg,png,pdf,webp',
        ]);
        $ticket = $request->user()->tickets()->create([
            'department' => $data['department'], 'course_id' => $data['course_id'] ?? null,
            'subject' => $data['subject'], 'status' => 'open', 'last_reply_at' => now(),
        ]);
        $ticket->replies()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'attachment' => $request->file('attachment')?->store('tickets', 'local'),
        ]);

        return redirect()->route('student.support.show', $ticket)->with('success', 'تم إرسال طلبك، سنرد عليك في أقرب وقت.');
    }

    public function show(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);

        return view('student.support.show', ['ticket' => $ticket->load('replies.user')]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);
        $data = $request->validate(['body' => 'required|max:5000']);
        $ticket->replies()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $ticket->update(['status' => 'open', 'last_reply_at' => now()]);

        return back()->with('success', 'تم إرسال ردك.');
    }
}
