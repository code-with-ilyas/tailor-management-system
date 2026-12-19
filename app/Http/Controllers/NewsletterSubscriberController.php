<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class NewsletterSubscriberController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $query = NewsletterSubscriber::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', '%' . $search . '%')
                    ->orWhere('source', 'like', '%' . $search . '%');
            });
        }

        $subscribers = $query->latest('subscribed_at')->paginate(20)->withQueryString();

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('subscribers._results', compact('subscribers', 'search'));
        }

        return view('subscribers.index', compact('subscribers', 'search'));
    }

    public function export()
    {
        $subscribers = NewsletterSubscriber::orderBy('email')->get();
        $filename = 'newsletter-subscribers-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($subscribers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Email', 'Source', 'Subscribed At']);
            foreach ($subscribers as $subscriber) {
                fputcsv($file, [
                    $subscriber->email,
                    $subscriber->source,
                    $subscriber->subscribed_at?->format('d M Y H:i'),
                ]);
            }
            fclose($file);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function destroy(NewsletterSubscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('success', 'Subscriber removed.');
    }
}
