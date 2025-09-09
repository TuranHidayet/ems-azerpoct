<?php

namespace App\Enums;

enum OrderStatus: string
{
    case NEW = 'new';
    case ASSIGNED = 'assigned';
    case ON_WAY_PICKUP = 'on_the_way_to_pickup';
    case PICKED_UP = 'picked_up';
    case ON_WAY_DELIVERY = 'on_the_way_to_delivery';
    case DELIVERED = 'delivered';
    case FAILED_DELIVERY = 'failed_delivery';
    case AT_SORTING_CENTER = 'at_sorting_center';
    case RETURNED_TO_SENDER = 'returned_to_sender';
    case CANCELLED = 'cancelled';
    case COMPLETED = 'completed';
}
