<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\PropertyInquiryType;
use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyInquiryResource;
use App\Models\PropertyInquiry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The visit requests and messages the signed-in person sent about properties,
 * with the agent's answer (status, confirmed date, note).
 */
class ClientPropertyInquiryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = PropertyInquiry::query()
            ->where('user_id', $request->user()->id)
            ->with(['property:id,title,city', 'property.images'])
            ->latest('id');

        $type = PropertyInquiryType::tryFrom((string) $request->query('type'));

        if ($type !== null) {
            $query->where('type', $type->value);
        }

        return PropertyInquiryResource::collection($query->paginate(20)->withQueryString());
    }
}
