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

    public function show($id)
    {
        $user = auth()->user();
        $item = InventoryItem::with('franchise')->findOrFail($id);

        if (!$user->isSuperAdmin() && $item->franchise_id != $user->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            ...$item->toArray(),
            'is_low_stock'  => $item->current_stock < $item->min_stock_level,
            'total_value'   => round($item->current_stock * $item->unit_cost, 2),
            'stock_percent' => min(100, round(($item->current_stock / ($item->min_stock_level * 3)) * 100)),
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'category'        => 'required|string|max:100',
            'unit'            => 'required|string|max:50',
            'current_stock'   => 'required|numeric|min:0',
            'min_stock_level' => 'required|numeric|min:0',
            'unit_cost'       => 'required|numeric|min:0',
            'franchise_id'    => 'nullable|exists:franchises,id',
        ]);

        // Restrict franchise for non-super admin
        if (!$user->isSuperAdmin()) {
            $data['franchise_id'] = $user->franchise_id;
        }

        $data['last_updated'] = now();

        $item = InventoryItem::create($data);

        // Log initial stock entry
        if ($data['current_stock'] > 0) {
            StockMovement::create([
                'inventory_item_id' => $item->id,
                'type'              => 'purchase',
                'quantity'          => $data['current_stock'],
                'unit_cost'         => $data['unit_cost'],
                'notes'             => 'Initial stock entry',
                'recorded_by'       => auth()->id(),
            ]);
        }

        return response()->json([
            'message' => 'Inventory item created successfully',
            'item'    => $item
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = auth()->user();

        $item = InventoryItem::findOrFail($id);

        // Restrict access for franchise users
        if (!$user->isSuperAdmin() && $item->franchise_id != $user->franchise_id) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $data = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'category'        => 'sometimes|string|max:100',
            'unit'            => 'sometimes|string|max:50',
            'min_stock_level' => 'sometimes|numeric|min:0',
            'unit_cost'       => 'sometimes|numeric|min:0',
            'franchise_id'    => 'nullable|exists:franchises,id',
        ]);

        if (!$user->isSuperAdmin()) {
            unset($data['franchise_id']);
        }

        $data['last_updated'] = now();

        $item->update($data);

        return response()->json([
            'message' => 'Inventory item updated successfully',
            'item'    => $item->fresh()
        ]);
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

    public function stockHistory($id)
    {
        $user = auth()->user();
        $item = InventoryItem::findOrFail($id);

        if (!$user->isSuperAdmin() && $item->franchise_id != $user->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $movements = $item->stockMovements()
            ->with('recordedBy')
            ->latest()
            ->get();

        return response()->json([
            'item'      => $item,
            'movements' => $movements,
        ]);
    }

    public function destroy($id)
    {
        $user = auth()->user();
        $item = InventoryItem::findOrFail($id);

        if (!$user->isSuperAdmin() && $item->franchise_id != $user->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $item->delete();

        return response()->json(['message' => 'Inventory item deleted successfully']);
    }
}
