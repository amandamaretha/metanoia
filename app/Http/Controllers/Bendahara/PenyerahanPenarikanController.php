<?php

namespace App\Http\Controllers\Bendahara;

use App\Http\Controllers\Controller;
use App\Models\Penarikan;
use App\Services\PenarikanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class PenyerahanPenarikanController extends Controller
{
    public function __construct(
        protected PenarikanService $penarikanService
    ) {}

    /**
     * Bendahara menandai bahwa uang penarikan telah diserahkan kepada nasabah.
     */
    public function serahkan(Request $request, Penarikan $penarikan): RedirectResponse|JsonResponse
    {
        $petugasId = (int) Auth::guard('petugas')->id();

        try {
            $result = $this->penarikanService->serahkan($penarikan, $petugasId);

            if (! $result['success']) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $result['message'],
                    ], 422);
                }

                return back()->with('error', $result['message']);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                ]);
            }

            return back()->with('success', $result['message']);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', $e->getMessage());
        }
    }
}
