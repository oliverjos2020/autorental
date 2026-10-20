<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Rating;
use App\Models\Vehicle;
use Illuminate\Validation\ValidationException;
use Exception;

class RatingController extends Controller
{
    /**
     * Rate a vehicle. The rater is the logged-in user.
     *
     * POST /api/v1/rating  { vehicle_id, rating (1-5), subject, details }
     */
    public function create(Request $request)
    {
        try {
            $data = $request->validate([
                'vehicle_id' => 'required|integer',
                'rating' => 'required|integer|min:1|max:5',
                'subject' => 'required',
                'details' => 'required'
            ]);

            $rater = auth('api')->user();
            if (!$rater) {
                return response()->json([
                    'responseMessage' => 'Unauthenticated',
                    'responseCode' => 401
                ], 401);
            }

            $vehicle = Vehicle::find($data['vehicle_id']);
            if (!$vehicle) {
                return response()->json([
                    'responseMessage' => 'Vehicle with id not found',
                    'responseCode' => 404
                ], 404);
            }

            // One rating per user per vehicle
            if (Rating::where('vehicle_id', $vehicle->id)->where('user_id', $rater->id)->exists()) {
                return response()->json([
                    'responseMessage' => 'You have already rated this vehicle',
                    'responseCode' => 400
                ], 400);
            }

            $create = Rating::create($data + ['user_id' => $rater->id]);
            if ($create):
                return response()->json([
                    'responseCode' => 201,
                    'responseMessage' => 'Thank you for your feedback',
                    'data' => $create,
                    'summary' => $this->summary($vehicle->id),
                ], 201);
            else:
                return response()->json([
                    'responseMessage' => 'An error occurred recording feedback', 
                    'responseCode' => 400
                ], 400);
            endif;
        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors(),
                'responseCode' => 422,
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'responseMessage' => $e->getMessage(),
                'responseCode' => 422, // Adding the response code
            ], 422);
        }
    }

    /**
     * Ratings for a vehicle, newest first, with the average and a 1-5 breakdown.
     *
     * GET /api/v1/rating/{vehicle_id}
     */
    public function fetch($vehicle_id)
    {
        try {
            if (empty($vehicle_id)) {
                return response()->json([
                    'errors' => 'Vehicle ID is required.',
                    'responseCode' => 400,
                ], 400);
            }

            if (!Vehicle::whereKey($vehicle_id)->exists()) {
                return response()->json([
                    'responseMessage' => 'Vehicle with id not found',
                    'responseCode' => 404
                ], 404);
            }

            $ratings = Rating::with('user:id,name,passport')
                ->where('vehicle_id', $vehicle_id)
                ->latest()
                ->get();

            return response()->json([
                'responseMessage' => 'Success', 
                'responseCode' => 200,
                'data' => $ratings,
                'summary' => $this->summary((int) $vehicle_id),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors(),
                'responseCode' => 422,
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'responseMessage' => $e->getMessage(),
                'responseCode' => 422, // Adding the response code
            ], 422);
        }
    }

    /**
     * @return array{average: float, count: int, breakdown: array<int,int>}
     */
    private function summary(int $vehicleId): array
    {
        $counts = Rating::where('vehicle_id', $vehicleId)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $breakdown = [];
        for ($star = 5; $star >= 1; $star--) {
            $breakdown[$star] = (int) ($counts[$star] ?? 0);
        }

        $count = array_sum($breakdown);
        $sum = 0;
        foreach ($breakdown as $star => $n) {
            $sum += $star * $n;
        }

        return [
            'average' => $count ? round($sum / $count, 1) : 0.0,
            'count' => $count,
            'breakdown' => $breakdown,
        ];
    }
}
