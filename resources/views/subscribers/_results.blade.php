<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="table-wrap">
        <table class="w-full text-sm text-left">
            <thead>
                <tr>
                    <th class="px-5 py-3.5">Email</th>
                    <th class="px-5 py-3.5 col-med">Source</th>
                    <th class="px-5 py-3.5 col-med">Subscribed</th>
                    <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($subscribers as $subscriber)
                    <tr>
                        <td class="px-5 py-4 font-semibold text-gray-900 cell-truncate">{{ $subscriber->email }}</td>
                        <td class="px-5 py-4 col-med">{{ ucfirst(str_replace('_', ' ', $subscriber->source ?? 'storefront')) }}</td>
                        <td class="px-5 py-4 col-med">{{ $subscriber->subscribed_at?->format('d M Y') }}</td>
                        <td class="px-5 py-4 text-right">
                            <form method="POST" action="{{ route('subscribers.destroy', $subscriber) }}" onsubmit="return confirm('Remove this subscriber?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-100">Remove</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-gray-500">No subscribers found yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-4 border-t border-gray-100">{{ $subscribers->links() }}</div>
</div>
