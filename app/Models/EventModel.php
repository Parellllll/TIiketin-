<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table          = 'events';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;
    protected $allowedFields  = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'description',
        'poster', 'event_date', 'start_time', 'end_time', 'venue', 'address',
        'status', 'is_featured',
    ];

    public function getPublishedEvents(?string $keyword = null, ?string $categorySlug = null, ?string $dateFilter = null): array
    {
        $builder = $this->select('events.*, event_categories.category_name, event_categories.slug as category_slug, event_categories.icon as category_icon, users.name as organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->where('events.status', 'published')
            ->orderBy('events.event_date', 'ASC');

        if ($keyword) {
            $builder->groupStart()
                ->like('events.event_name', $keyword)
                ->orLike('events.venue', $keyword)
                ->orLike('events.description', $keyword)
                ->groupEnd();
        }
        if ($categorySlug) {
            $builder->where('event_categories.slug', $categorySlug);
        }
        if ($dateFilter) {
            $builder->where('events.event_date', $dateFilter);
        }

        $events = $builder->findAll();
        return $this->attachTicketStats($events);
    }

    public function findBySlugWithDetails(string $slug): ?array
    {
        $event = $this->select('events.*, event_categories.category_name, event_categories.slug as category_slug, users.name as organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->where('events.slug', $slug)
            ->first();

        if (!$event) {
            return null;
        }
        $list = $this->attachTicketStats([$event]);
        return $list[0];
    }

    public function getForManagement(string $roleSlug, int $userId, ?string $keyword = null): array
    {
        $builder = $this->select('events.*, event_categories.category_name, users.name as organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->orderBy('events.id', 'DESC');

        if ($roleSlug === 'organizer') {
            $builder->where('events.organizer_id', $userId);
        } elseif ($roleSlug === 'officer') {
            $builder->join('event_officers', 'event_officers.event_id = events.id')
                ->where('event_officers.officer_id', $userId);
        }

        if ($keyword) {
            $builder->groupStart()
                ->like('events.event_name', $keyword)
                ->orLike('events.venue', $keyword)
                ->groupEnd();
        }

        return $this->attachTicketStats($builder->findAll());
    }

    public function attachTicketStats(array $events): array
    {
        if ($events === []) {
            return [];
        }
        $tcModel = new TicketCategoryModel();
        foreach ($events as &$ev) {
            $tcs = $tcModel->where('event_id', $ev['id'])->findAll();
            $minPrice  = null;
            $totalQuota = 0;
            $totalAvail = 0;
            $totalSold  = 0;
            foreach ($tcs as $tc) {
                $avail = max(0, (int) $tc['quota'] - (int) $tc['reserved_qty'] - (int) $tc['sold_qty']);
                $totalQuota += (int) $tc['quota'];
                $totalSold  += (int) $tc['sold_qty'];
                if ($tc['status'] === 'active') {
                    $totalAvail += $avail;
                    if ($minPrice === null || (float) $tc['price'] < $minPrice) {
                        $minPrice = (float) $tc['price'];
                    }
                }
            }
            $ev['min_price']       = $minPrice ?? 0;
            $ev['total_quota']     = $totalQuota;
            $ev['total_available'] = $totalAvail;
            $ev['total_sold']      = $totalSold;
            $ev['ticket_count']    = count($tcs);
        }
        unset($ev);
        return $events;
    }
}
