<?php
if (!defined('ABSPATH')) exit;

/**
 * Single source of truth for the Twig placeholder variables available in
 * admin-authored templates (ticket PDFs and congress section text). Grouped
 * for a dropdown UI. Tokens are the inner Twig expression (no braces).
 */
class sasoEventtickets_TemplateVariables {

    public static function getList(): array {
        return [
            ['group' => __('Ticket', 'event-tickets-with-ticket-scanner'),   'label' => __('Ticket number', 'event-tickets-with-ticket-scanner'),   'token' => 'TICKET.public_ticket_number'],
            ['group' => __('Ticket', 'event-tickets-with-ticket-scanner'),   'label' => __('Start date', 'event-tickets-with-ticket-scanner'),      'token' => 'TICKET.start_date'],
            ['group' => __('Ticket', 'event-tickets-with-ticket-scanner'),   'label' => __('Start time', 'event-tickets-with-ticket-scanner'),      'token' => 'TICKET.start_time'],
            ['group' => __('Ticket', 'event-tickets-with-ticket-scanner'),   'label' => __('Location', 'event-tickets-with-ticket-scanner'),        'token' => 'TICKET.location'],
            ['group' => __('Ticket', 'event-tickets-with-ticket-scanner'),   'label' => __('Seat label', 'event-tickets-with-ticket-scanner'),      'token' => 'TICKET.seat_label'],
            ['group' => __('Ticket', 'event-tickets-with-ticket-scanner'),   'label' => __('Name per ticket', 'event-tickets-with-ticket-scanner'), 'token' => 'TICKET.name_per_ticket'],
            ['group' => __('Order', 'event-tickets-with-ticket-scanner'),    'label' => __('Order number', 'event-tickets-with-ticket-scanner'),    'token' => 'ORDER.get_order_number()'],
            ['group' => __('Order', 'event-tickets-with-ticket-scanner'),    'label' => __('Order date paid', 'event-tickets-with-ticket-scanner'), 'token' => 'TICKET.order_date_paid_text'],
            ['group' => __('Customer', 'event-tickets-with-ticket-scanner'), 'label' => __('First name', 'event-tickets-with-ticket-scanner'),      'token' => 'CUSTOMER.first_name'],
            ['group' => __('Customer', 'event-tickets-with-ticket-scanner'), 'label' => __('Last name', 'event-tickets-with-ticket-scanner'),       'token' => 'CUSTOMER.last_name'],
            ['group' => __('Customer', 'event-tickets-with-ticket-scanner'), 'label' => __('Email', 'event-tickets-with-ticket-scanner'),           'token' => 'CUSTOMER.user_email'],
            ['group' => __('Product', 'event-tickets-with-ticket-scanner'),  'label' => __('Product name', 'event-tickets-with-ticket-scanner'),    'token' => 'PRODUCT.get_name()'],
        ];
    }
}
