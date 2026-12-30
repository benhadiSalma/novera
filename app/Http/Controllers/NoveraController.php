<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderSubmission;
use App\Services\OrderProcessingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;
use App\Services\BenchmarkAnalysisService;

class NoveraController extends Controller
{
    public function benchmark(BenchmarkAnalysisService $analysis)
{
    return view('benchmark.index', [
        'benchmark' => $analysis->summary(),
    ]);
}
    public function __construct(
        private OrderProcessingService $processing
    ) {}

    public function dashboard()
    {
        return view('dashboard', [
            'totalOrders' => Order::count(),

            'totalSubmissions' => OrderSubmission::count(),

            'pendingReviews' => OrderSubmission::whereIn(
                'status', ['review', 'clarify']
            )->count(),

            'averageTime' => OrderSubmission::whereIn(
                'status', ['saved', 'approved', 'review', 'clarify']
            )->avg('processing_time_ms'),

            'recentSubmissions' => OrderSubmission::latest()
                ->take(5)
                ->get(),
        ]);
    }

    public function create()
    {
        return view('submissions.create');
    }

    public function store(Request $request)

    {
        // Allow longer AI processing for local development.
        set_time_limit(600);

        $data = $request->validate([
            'agent' => ['required', 'in:light,advanced'],

            'message' => [
                'nullable',
                'required_without:audio',
                'prohibits:audio',
                'string',
                'max:10000',
            ],

            'audio' => [
                'nullable',
                'required_without:message',
                'prohibits:message',
                'file',
                'mimes:wav,mp3,mp4,m4a,ogg,flac,webm',
                'max:10240',
            ],
        ]);

        $submission = $this->processing->process(
            agent: $data['agent'],
            message: $data['message'] ?? null,
            audioPath: $request->file('audio')?->getRealPath()
        );

        return redirect()->route(
            'submissions.show',
            $submission
        );
    }

    public function show(OrderSubmission $submission)
    {
        return view('submissions.show', [
            'submission' => $submission->load('order.items'),
        ]);
    }

    public function history()
    {
        return view('submissions.index', [
            'submissions' => OrderSubmission::latest()
                ->paginate(15),
        ]);
    }

    public function orders()
    {
        return view('orders.index', [
            'orders' => Order::with('items')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function reviews()
    {
        return view('reviews.index', [
            'submissions' => OrderSubmission::whereIn(
                'status', ['review', 'clarify']
            )->latest()->paginate(15),
        ]);
    }

    public function approve(
        Request $request,
        OrderSubmission $submission
    ) {
        $data = $request->validate([
            'supplier' => ['required', 'string', 'max:255'],
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],

            'items.*.product' => [
                'required',
                'string',
                'max:255',
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999.999',
                'decimal:0,3',
            ],

            'items.*.unit' => [
                'required',
                Rule::in([
                    'kg', 'g', 'l', 'ml',
                    'piece', 'box', 'bottle', 'bag',
                ]),
            ],
        ]);

        $data['notes'] ??= null;

        $data['items'] = array_values($data['items']);

        foreach ($data['items'] as &$item) {
            $item['quantity'] = (float) $item['quantity'];
        }

        unset($item);

        try {
            $this->processing->approve(
                $submission,
                $data
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'submission' => $exception->getMessage(),
            ]);
        }

        return redirect()->route(
            'submissions.show',
            $submission
        )->with('success', 'Bestelling goedgekeurd.');
    }

    public function reject(OrderSubmission $submission)
    {
        try {
            $this->processing->reject($submission);
        } catch (RuntimeException $exception) {
            return back()->withErrors([
                'submission' => $exception->getMessage(),
            ]);
        }

        return redirect()->route('reviews.index')
            ->with('success', 'Bestelling afgewezen.');
    }
}

