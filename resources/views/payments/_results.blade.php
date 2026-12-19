    <!-- Payments Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="table-wrap">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-med">#</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Order #</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-med">Date</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-low">Method</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-low">Transaction ID</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($payments as $index => $payment)
                    <tr class="hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4 text-sm text-gray-500 col-med">
                            {{ $payments->firstItem() + $index }}
                        </td>
                        <td class="px-6 py-4">
                            <a href="{{ route('orders.show', $payment->order) }}" class="font-mono text-sm text-blue-600 hover:underline">
                                {{ $payment->order->order_number }}
                            </a>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                    <span class="text-xs font-bold text-white">{{ substr($payment->customer->name, 0, 2) }}</span>
                                </div>
                                <span class="font-medium text-gray-800">{{ $payment->customer->name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 col-med">{{ $payment->payment_date->format('d M Y') }}</td>
                        <td class="px-6 py-4 col-low">
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $payment->payment_method_badge['color'] }}">
                                <i class="fas 
                                    {{ $payment->payment_method == 'cash' ? 'fa-money-bill-wave' : '' }}
                                    {{ $payment->payment_method == 'card' ? 'fa-credit-card' : '' }}
                                    {{ $payment->payment_method == 'online' ? 'fa-mobile-alt' : '' }} mr-1"></i>
                                {{ $payment->payment_method_badge['label'] }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-green-600">{{ \App\Support\Money::format($payment->amount) }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500 col-low cell-truncate">{{ $payment->transaction_id ?? '-' }}</td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('payments.show', $payment) }}" 
                                   class="text-blue-600 hover:text-blue-800 transition-colors" 
                                   title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('payments.edit', $payment) }}" 
                                   class="text-yellow-600 hover:text-yellow-800 transition-colors" 
                                   title="Edit Payment">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('payments.destroy', $payment) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="text-red-600 hover:text-red-800 transition-colors" 
                                            title="Delete Payment"
                                            onclick="return confirm('Delete this payment record?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-credit-card text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">No payments recorded yet</p>
                                <p class="text-sm text-gray-400 mt-1">Click "Record Payment" to add a payment</p>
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
        {{ $payments->links() }}
    </div>
