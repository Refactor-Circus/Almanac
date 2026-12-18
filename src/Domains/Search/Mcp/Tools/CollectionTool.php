<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RefactorCircus\Almanac\Domains\Library\Enums\FieldMode;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;
use RefactorCircus\Almanac\Domains\Library\Support\Field;
use RefactorCircus\Almanac\Domains\Search\Data\RetrievePassagesData;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Mcp\Requests\CollectionToolMcpRequest;
use RefactorCircus\Almanac\Domains\Search\Support\ResultSchema;
use RefactorCircus\Almanac\Domains\Search\Support\ToolInputs;
use RefactorCircus\Keystone\Mcp\Tool;

/**
 * A read-only tool fixed to one collection (AC 64), from the collection's
 * `tool` config: its name, title and description, whether it searches
 * documents or retrieves passages, and `parameters` renames. Its inputs
 * are flat: one list of strings per owner type and taxonomy, named by the
 * field's parameter (or its rename), so a host can present a corpus under
 * its own name and vocabulary.
 */
#[IsReadOnly]
#[IsOpenWorld(false)]
final class CollectionTool extends Tool
{
    public const string SEARCH = 'search';

    public const string RETRIEVE = 'retrieve';

    /**
     * @param  array<string, Field>  $fields  The collection's owner types and taxonomies, by key.
     * @param  array<string, string>  $renames  Input name (or field key) => the name the tool shows.
     */
    public function __construct(
        public readonly Collection $collection,
        public readonly string $kind,
        public readonly array $fields,
        private readonly array $renames,
        string $name,
        string $title,
        string $description,
    ) {
        $this->name = $name;
        $this->title = $title;
        $this->description = $description;
    }

    public function handle(CollectionToolMcpRequest $request): Response|ResponseFactory
    {
        return $request->forTool($this)->persist();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        $canonical = $this->kind === self::SEARCH ? ToolInputs::search($schema) : ToolInputs::retrieve($schema);
        unset($canonical['collection'], $canonical['filters'], $canonical['boosts']);
        $inputs = [];

        foreach ($canonical as $name => $type) {
            $inputs[$this->exposed($name)] = $type;
        }

        foreach ($this->fields as $field) {
            $inputs[$this->exposedField($field)] = $schema->array()->items($schema->string())->description(
                $field->mode === FieldMode::Filter
                    ? "{$field->label}: restrict to these values (alternatives); use values list-filter-values-tool gave."
                    : "{$field->label}: rank these values higher; never excludes.",
            );
        }

        return $inputs;
    }

    /**
     * @return array<string, Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return $this->kind === self::SEARCH
            ? ResultSchema::search($schema, array_keys($this->fields))
            : ResultSchema::retrieve($schema);
    }

    /**
     * The validation rules under the names the tool shows.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $canonical = $this->kind === self::SEARCH ? SearchDocumentsData::rules() : RetrievePassagesData::rules();
        $rules = [];

        foreach ($canonical as $name => $rule) {
            $root = explode('.', $name)[0];

            if (in_array($root, ['collection', 'filters', 'boosts'], true)) {
                continue;
            }

            $rules[$this->exposed($root).substr($name, strlen($root))] = $this->renamedReferences($rule);
        }

        foreach ($this->fields as $field) {
            $rules[$this->exposedField($field)] = ['sometimes', 'array', 'max:100'];
            $rules[$this->exposedField($field).'.*'] = ['string', 'max:255'];
        }

        return $rules;
    }

    /**
     * Validated input under the tool's names, back under the Data's own:
     * field values go under `filters` or `boosts` by field key.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function canonical(array $validated): array
    {
        $input = ['collection' => $this->collection->key, 'filters' => [], 'boosts' => []];
        $fieldNames = [];
        $inputNames = [];

        foreach ($this->fields as $field) {
            $fieldNames[$this->exposedField($field)] = $field;
        }

        foreach ($this->canonicalNames() as $canonical) {
            $inputNames[$this->exposed($canonical)] = $canonical;
        }

        foreach ($validated as $name => $value) {
            if (isset($fieldNames[$name])) {
                $field = $fieldNames[$name];
                $input[$field->mode === FieldMode::Filter ? 'filters' : 'boosts'][$field->key] = $value;
            } elseif (isset($inputNames[$name])) {
                $input[$inputNames[$name]] = $value;
            }
        }

        return $input;
    }

    /**
     * The top-level inputs of the Data the tool fills, but the collection,
     * filters and boosts it sets itself.
     *
     * @return list<string>
     */
    private function canonicalNames(): array
    {
        $names = [];

        foreach (array_keys($this->kind === self::SEARCH ? SearchDocumentsData::rules() : RetrievePassagesData::rules()) as $name) {
            $names[] = explode('.', $name)[0];
        }

        return array_values(array_diff(array_unique($names), ['collection', 'filters', 'boosts']));
    }

    private function exposed(string $name): string
    {
        return $this->renames[$name] ?? $name;
    }

    private function exposedField(Field $field): string
    {
        return $this->renames[$field->key] ?? $this->renames[$field->parameter] ?? $field->parameter;
    }

    /**
     * A rule naming another input (`after_or_equal:updated_from`) names it
     * as the tool shows it.
     */
    private function renamedReferences(mixed $rule): mixed
    {
        if (! is_array($rule)) {
            return $rule;
        }

        return array_map(function (mixed $part): mixed {
            if (! is_string($part) || ! str_contains($part, ':')) {
                return $part;
            }

            [$name, $arguments] = explode(':', $part, 2);
            $arguments = implode(',', array_map(fn (string $argument): string => isset($this->renames[$argument]) ? $this->renames[$argument] : $argument, explode(',', $arguments)));

            return $name.':'.$arguments;
        }, $rule);
    }
}
