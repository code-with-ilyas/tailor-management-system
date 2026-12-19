    <!-- Orders Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="table-wrap">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Order #</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-med">Date</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider col-med">Total</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider col-low">Paid</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Due</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($orders as $order)
                    <tr class="hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4">
                            <span class="font-mono text-sm font-semibold text-blue-600 cell-nowrap">{{ $order->order_number }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                    <span class="text-xs font-bold text-white">{{ substr($order->customer?->name ?? $order->guest_name ?? 'C', 0, 2) }}</span>
                                </div>
                                <span class="font-medium text-gray-800">{{ $order->customer?->name ?? $order->guest_name ?? 'Guest' }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 col-med">{{ $order->order_date->format('d M Y') }}</td>
                        <td class="px-6 py-4 text-right font-semibold text-gray-800 col-med">{{ \App\Support\Money::format($order->total_amount) }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 text-xs rounded-full {{ $order->status_badge }}">
                                {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right text-green-600 font-semibold col-low">{{ \App\Support\Money::format($order->paid_amount) }}</td>
                        <td class="px-6 py-4 text-right text-red-600 font-semibold cell-nowrap">{{ \App\Support\Money::format($order->remaining_amount) }}</td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('orders.show', $order) }}" 
                                   class="text-blue-600 hover:text-blue-800 transition-colors" 
                                   title="View Order">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if($order->status != 'delivered' && $order->status != 'cancelled')
                                <a href="{{ route('orders.edit', $order) }}" 
                                   class="text-yellow-600 hover:text-yellow-800 transition-colors" 
                                   title="Edit Order">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @endif
                                @if($order->status == 'pending')
                                <form action="{{ route('orders.destroy', $order) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="text-red-600 hover:text-red-800 transition-colors" 
                                            title="Delete Order"
                                            onclick="return confirm('Delete this order?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-shopping-cart text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">No orders found</p>
                                <p class="text-sm text-gray-400 mt-1">Click "New Order" to create your first order</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Pagination -->
    <div class="mt-4">
        {{ $orders->links() }}
    </div>
