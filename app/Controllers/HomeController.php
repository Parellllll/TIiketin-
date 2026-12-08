<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Services\BookingService;

class HomeController extends BaseController
{
    public function index()
    {
        (new BookingService())->releaseExpiredBookings();

        $eventModel    = new EventModel();
        $categoryModel = new EventCategoryModel();

        $allEvents = $eventModel->getPublishedEvents();
        $featured  = array_values(array_filter($allEvents, static fn ($e) => (int) $e['is_featured'] === 1));
        if ($featured === []) {
            $featured = array_slice($allEvents, 0, 3);
        }

        // Event terbaru
        $latest = $allEvents;
        usort($latest, static fn ($a, $b) => ((int) $b['id'] <=> (int) $a['id']));

        return view('home/index', [
            'title'          => 'TIKETIN — Pemesanan Tiket Acara Online',
            'categories'     => $categoryModel->findAll(),
            'featuredEvents' => array_slice($featured, 0, 3),
            'latestEvents'   => array_slice($latest, 0, 6),
            'totalEvents'    => count($allEvents),
        ]);
    }
}
