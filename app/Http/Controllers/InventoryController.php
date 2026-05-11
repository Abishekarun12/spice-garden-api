<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\StockMovement;
use Illuminate\Http\Request;

// app/Http/Controllers/Api/InventoryController.php
class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = InventoryItem::query();

        if (!$user->isSuperAdmin()) {
            $query->where('franchise_id', $user->franchise_id);
        }
        if ($request->franchise_id) {
            $query->where('franchise_id', $request->franchise_id);
        }

        $items = $query->get()->map(function ($item) {
            return [
                ...$item->toArray(),
                'is_low_stock'  => $item->current_stock < $item->min_stock_level,
                'total_value'   => $item->current_stock * $item->unit_cost,
                'stock_percent' => min(100, round(($item->current_stock / ($item->min_stock_level * 3)) * 100)),
            ];
        });

        return response()->json($items);
    }

    public function updateStock(Request $request, $id)
    {
        $data = $request->validate([
            'type'      => 'required|in:purchase,usage,waste,adjustment',
            'quantity'  => 'required|numeric',
            'unit_cost' => 'nullable|numeric',
            'notes'     => 'nullable|string',
        ]);

        $item = InventoryItem::findOrFail($id);

        // Log movement
        StockMovement::create([
            'inventory_item_id' => $item->id,
            'type'              => $data['type'],
            'quantity'          => $data['quantity'],
            'unit_cost'         => $data['unit_cost'] ?? $item->unit_cost,
            'notes'             => $data['notes'],
            'recorded_by'       => auth()->id(),
        ]);

        // Update stock
        if (in_array($data['type'], ['purchase', 'adjustment'])) {
            $item->increment('current_stock', $data['quantity']);
        } else {
            $item->decrement('current_stock', $data['quantity']);
        }

        $item->update(['last_updated' => now()]);

        return response()->json(['message' => 'Stock updated', 'item' => $item->fresh()]);
    }

    public function lowStock()
    {
        $user  = auth()->user();
        $query = InventoryItem::whereRaw('current_stock < min_stock_level');

        if (!$user->isSuperAdmin()) {
            $query->where('franchise_id', $user->franchise_id);
        }

        return response()->json($query->with('franchise')->get());
    }
}
