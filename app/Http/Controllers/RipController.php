<?php

namespace App\Http\Controllers;

use App\Services\RipService;
use App\Http\Requests\RipRequest;

class RipController extends Controller
{
    public function __construct(private readonly RipService $ripService)
    {
    }

    public function store(RipRequest $request)
    {
        $userId = $request->validated()['id'];

        $this->ripService->store($userId);

        return
            [
                'status' => 'ok',
                'url' => route('admin.users')
            ];
    }

    public function destroy(RipRequest $request)
    {
        $id = $request->validated('id');

        $this->ripService->delete($id);

        return response('ok', 200);
    }
}
