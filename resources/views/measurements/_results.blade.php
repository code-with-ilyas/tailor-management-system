    <!-- Measurements Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="table-wrap">
            <table class="w-full">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-med">#</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-med">Chest</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-low">Waist</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-low">Length</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-low">Shoulders</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider col-low">Sleeves</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider col-med">Default</th>
                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($measurements as $index => $measurement)
                    <tr class="hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4 text-sm text-gray-500 col-med">
                            {{ $measurements->firstItem() + $index }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                    <span class="text-xs font-bold text-white">{{ substr($measurement->customer->name, 0, 2) }}</span>
                                </div>
                                <span class="font-medium text-gray-800"><a href="{{ route('customers.workspace', $measurement->customer) }}" class="hover:text-amber-700 hover:underline">{{ $measurement->customer->name }}</a></span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <i class="fas fa-tag text-gray-400 mr-1 text-xs"></i>
                            {{ $measurement->name ?? 'Standard' }}
                            @if($measurement->hasCardStyles())
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach(\App\Models\Measurement::STYLES as $group => $def)
                                        @if($measurement->styleLabel($group))
                                            <span class="inline-block px-2 py-0.5 rounded-full bg-[#141418] text-amber-400 text-[10px] font-semibold">{{ $def['label'] }}: {{ $measurement->styleLabel($group) }}</span>
                                        @endif
                                    @endforeach
                                    @foreach($measurement->extraOptionLabels() as $lbl)
                                        <span class="inline-block px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-semibold">{{ $lbl }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 col-med">{{ $measurement->chest ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-sm text-gray-600 col-low">{{ $measurement->waist ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-sm text-gray-600 col-low">{{ $measurement->length ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-sm text-gray-600 col-low">{{ $measurement->shoulders ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-sm text-gray-600 col-low">{{ $measurement->sleeves ?? '-' }}\"</td>
                        <td class="px-6 py-4 text-center col-med">
                            @if($measurement->is_default)
                                <i class="fas fa-star text-yellow-500 text-lg"></i>
                            @else
                                <i class="fas fa-star text-gray-300 text-lg"></i>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('measurements.print', ['measurement' => $measurement->id, 'autoprint' => 1, 'return_to' => 'index']) }}"
                                   class="text-amber-600 hover:text-amber-800 transition-colors"
                                   title="Print Card Slip">
                                    <i class="fas fa-print"></i>
                                </a>
                                <a href="{{ route('measurements.show', $measurement) }}" 
                                   class="text-blue-600 hover:text-blue-800 transition-colors" 
                                   title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('orders.create', ['customer_id' => $measurement->customer_id, 'measurement_id' => $measurement->id]) }}"
                                   class="text-emerald-600 hover:text-emerald-800 transition-colors"
                                   title="Copy to New Order">
                                    <i class="fas fa-copy"></i>
                                </a>
                                <a href="{{ route('measurements.edit', $measurement) }}" 
                                   class="text-yellow-600 hover:text-yellow-800 transition-colors" 
                                   title="Edit Measurements">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @if($measurement->orders->count() == 0)
                                <form action="{{ route('measurements.destroy', $measurement) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="text-red-600 hover:text-red-800 transition-colors" 
                                            title="Delete"
                                            onclick="return confirm('Delete these measurements?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fas fa-ruler-combined text-5xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">No measurements found</p>
                                <p class="text-sm text-gray-400 mt-1">Click "Add Measurements" to create customer measurements</p>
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
        {{ $measurements->links() }}
    </div>
