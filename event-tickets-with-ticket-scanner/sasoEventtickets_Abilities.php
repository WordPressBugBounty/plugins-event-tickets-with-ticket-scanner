<?php
if (!defined('ABSPATH')) exit; // direct access protection
include_once(plugin_dir_path(__FILE__)."init_file.php");

/**
 * Publishes the option registry through the WordPress Abilities API so an AI
 * agent (the WordPress AI plugin, an MCP client) can read every setting with
 * its label, description, type and use-case assignment before it proposes a
 * change.
 *
 * The payload is the registry the admin UI already works with - there is no
 * second list to maintain. A new option becomes visible to the assistant as
 * soon as it exists in the registry, no preset list has to be updated.
 */
class sasoEventtickets_Abilities {

	/**
	 * The namespace is deliberately more specific than a short abbreviation.
	 * The Events Calendar ships a plugin named "Event Tickets" too, and a
	 * namespace collision would silently keep the other plugin's ability.
	 */
	private const ABILITY_LIST_OPTIONS = 'event-tickets-scanner/list-options';
	private const CATEGORY = 'event-tickets';

	private $MAIN;
	private $_prefix;

	public function __construct($MAIN, $_prefix) {
		$this->MAIN = $MAIN;
		$this->_prefix = $_prefix;
		// The ability schema references sasoEventtickets_Options::USE_CASES.
		// That class is normally loaded lazily by getOptions(), but the
		// abilities registry can fire before the options object was ever
		// built — then the constant is undefined and the registration ends in
		// a fatal error. Load the file here so the class is always available.
		if (!class_exists('sasoEventtickets_Options')) {
			include_once plugin_dir_path(__FILE__)."sasoEventtickets_Options.php";
		}
	}

	/**
	 * Registers the ability category. WordPress requires a category before an
	 * ability can reference it, and the categories registry fires before the
	 * abilities registry.
	 */
	public function registerCategory(): void {
		if (!function_exists('wp_register_ability_category')) {
			return;
		}
		if (function_exists('wp_has_ability_category') && wp_has_ability_category(self::CATEGORY)) {
			return;
		}
		wp_register_ability_category(self::CATEGORY, [
			'label' => __('Event Tickets', 'event-tickets-with-ticket-scanner'),
			'description' => __('Read and configure the Event Tickets settings with the help of an AI assistant.', 'event-tickets-with-ticket-scanner'),
		]);
	}

	/**
	 * Registers the abilities. The core fires this action lazily, when the
	 * abilities registry is built for the first time.
	 */
	public function registerAbilities(): void {
		if (!function_exists('wp_register_ability')) {
			return;
		}
		if (function_exists('wp_has_ability') && wp_has_ability(self::ABILITY_LIST_OPTIONS)) {
			return;
		}
		wp_register_ability(self::ABILITY_LIST_OPTIONS, [
			'label' => __('Event Tickets options', 'event-tickets-with-ticket-scanner'),
			'description' => __('Lists the Event Tickets settings with their label, description, type and the kinds of sale they apply to. Use this before suggesting a setting change, so the option keys and values you propose are real ones. Narrow the result with the section or usecase parameter when the full list is too large.', 'event-tickets-with-ticket-scanner'),
			'category' => self::CATEGORY,
			'execute_callback' => [$this, 'executeListOptions'],
			// The capability check lives in the permission callback — the
			// Abilities API has no "required_capabilities" property and
			// rejects unknown ones with a _doing_it_wrong notice.
			'permission_callback' => [$this, 'canReadOptions'],
			'input_schema' => [
				'type' => 'object',
				'properties' => [
					'section' => [
						'type' => 'string',
						'description' => __('Only return the options of this section, for example "Ticket scanner" or "Ticket PDF settings".', 'event-tickets-with-ticket-scanner'),
					],
					'usecase' => [
						'type' => 'string',
						'enum' => sasoEventtickets_Options::USE_CASES,
						'description' => __('Only return the options that apply to this kind of sale. Options that belong to no kind of sale are left out.', 'event-tickets-with-ticket-scanner'),
					],
					'include_values' => [
						'type' => 'boolean',
						'default' => false,
						'description' => __('Also return the current value and the default value of every option. Off by default, because it roughly doubles the size of the answer.', 'event-tickets-with-ticket-scanner'),
					],
				],
			],
			'output_schema' => [
				'type' => 'object',
				'properties' => [
					'total' => [
						'type' => 'integer',
						'description' => __('Number of options in the whole registry.', 'event-tickets-with-ticket-scanner'),
					],
					'returned' => [
						'type' => 'integer',
						'description' => __('Number of options in this answer.', 'event-tickets-with-ticket-scanner'),
					],
					'sections' => [
						'type' => 'array',
						'description' => __('The options, grouped by the section of the settings page they live in.', 'event-tickets-with-ticket-scanner'),
						'items' => [
							'type' => 'object',
							'properties' => [
								'key' => ['type' => 'string'],
								'label' => ['type' => 'string'],
								'options' => [
									'type' => 'array',
									'items' => [
										'type' => 'object',
										'properties' => [
											'key' => ['type' => 'string'],
											'label' => ['type' => 'string'],
											'desc' => ['type' => 'string'],
											'type' => ['type' => 'string'],
											'usecases' => ['type' => 'array', 'items' => ['type' => 'string']],
											'value' => ['type' => ['string', 'integer', 'number', 'boolean', 'null']],
											'default' => ['type' => ['string', 'integer', 'number', 'boolean', 'null']],
										],
									],
								],
							],
						],
					],
				],
			],
			'meta' => [
				'public' => true,
				'annotations' => [
					'readonly' => true,
					'destructive' => false,
					'idempotent' => true,
				],
			],
		]);
	}

	/**
	 * The settings are admin data - only an administrator may read them.
	 */
	public function canReadOptions(): bool {
		return current_user_can('manage_options');
	}

	/**
	 * Returns the option registry, grouped into the sections of the settings
	 * page. The grouping follows the admin UI: a heading opens a section and
	 * the options below it belong to that section.
	 *
	 * @param array<string,mixed> $input
	 * @return array<string,mixed>
	 */
	public function executeListOptions($input = []): array {
		$input = is_array($input) ? $input : [];
		$sectionFilter = isset($input['section']) && is_string($input['section']) ? trim($input['section']) : '';
		$usecaseFilter = isset($input['usecase']) && is_string($input['usecase']) ? trim($input['usecase']) : '';
		$includeValues = !empty($input['include_values']);

		$registry = $this->MAIN->getOptions()->getOptions();
		$sections = $this->groupIntoSections($registry);

		$total = 0;
		foreach ($sections as $section) {
			$total += count($section['options']);
		}

		$result = [];
		$returned = 0;
		foreach ($sections as $section) {
			if ($sectionFilter !== '' && !$this->sectionMatches($section, $sectionFilter)) {
				continue;
			}
			$options = [];
			foreach ($section['options'] as $option) {
				if ($usecaseFilter !== '' && !in_array($usecaseFilter, $option['usecases'], true)) {
					continue;
				}
				$options[] = $option;
				$returned++;
			}
			if (empty($options)) {
				continue;
			}
			$result[] = [
				'key' => $section['key'],
				'label' => $section['label'],
				'options' => $options,
			];
		}

		$payload = [
			'total' => $total,
			'returned' => $returned,
			'sections' => $result,
		];

		if (!$includeValues) {
			$this->stripValues($payload);
		}

		return $payload;
	}

	/**
	 * Groups the flat option list into the sections of the settings page.
	 * A heading opens a section, the options below it belong to it. Items
	 * that are not rendered as a setting (headings, description blocks) are
	 * no settings and stay out of the list.
	 *
	 * @param array<int,array<string,mixed>> $registry
	 * @return array<int,array<string,mixed>>
	 */
	private function groupIntoSections(array $registry): array {
		$sections = [];
		$currentIndex = null;

		foreach ($registry as $option) {
			$type = isset($option['type']) ? (string)$option['type'] : '';
			if ($type === 'heading') {
				$sections[] = [
					'key' => (string)$option['key'],
					'label' => (string)($option['label'] ?? ''),
					'options' => [],
				];
				$currentIndex = count($sections) - 1;
				continue;
			}
			if ($type === 'desc') {
				continue;
			}
			if (!empty($option['additional']['doNotRender'])) {
				continue;
			}
			if ($currentIndex === null) {
				// Options before the first heading (the premium license key)
				// would be lost otherwise.
				$sections[] = [
					'key' => '_general',
					'label' => __('General', 'event-tickets-with-ticket-scanner'),
					'options' => [],
				];
				$currentIndex = count($sections) - 1;
			}
			$sections[$currentIndex]['options'][] = $this->normalizeOption($option);
		}

		return $sections;
	}

	/**
	 * Reduces an option to the fields an assistant needs: what it is called,
	 * what it does, what type it is and for which kinds of sale it counts.
	 *
	 * @param array<string,mixed> $option
	 * @return array<string,mixed>
	 */
	private function normalizeOption(array $option): array {
		$normalized = [
			'key' => (string)($option['key'] ?? ''),
			'label' => (string)($option['label'] ?? ''),
			'desc' => (string)($option['desc'] ?? ''),
			'type' => (string)($option['type'] ?? ''),
			'usecases' => [],
		];
		if (isset($option['usecases']) && is_array($option['usecases'])) {
			$normalized['usecases'] = array_values($option['usecases']);
		}
		$normalized['value'] = $this->scalarOrNull($option['value'] ?? null);
		$normalized['default'] = $this->scalarOrNull($option['default'] ?? null);
		return $normalized;
	}

	/**
	 * A section matches the filter by its label and by its key, so both
	 * "Ticket scanner" and "h12a" find the same section.
	 *
	 * @param array<string,mixed> $section
	 */
	private function sectionMatches(array $section, string $filter): bool {
		if (strcasecmp($section['key'], $filter) === 0) {
			return true;
		}
		return stripos($section['label'], $filter) !== false;
	}

	/**
	 * Removes the current and default value from the payload. They are not
	 * needed to propose a setting and roughly double the size of the answer.
	 *
	 * @param array<string,mixed> $payload
	 */
	private function stripValues(array &$payload): void {
		foreach ($payload['sections'] as &$section) {
			foreach ($section['options'] as &$option) {
				unset($option['value'], $option['default']);
			}
			unset($option);
		}
		unset($section);
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	private function scalarOrNull($value) {
		if (is_scalar($value)) {
			return $value;
		}
		return null;
	}
}
