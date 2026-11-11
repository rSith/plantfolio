<?php
// AI care guide: the five sections, which species a plant's guide is for, and the care_guides cache (one saved guide
// per species, so the local LLM writes each guide once). The call to the LLM itself is in includes/llm-client.php.

require_once __DIR__ . '/db.php';

/**
 * The five sections in the order the card shows them: key in guide_json → label and Lucide icon.
 * The model is asked for exactly these keys, and stage B saves a guide only when all five are present.
 */
function care_guide_sections()
{
    return [
        'light'             => ['label' => 'Light',                 'icon' => 'sun'],
        'soil_fertilizer'   => ['label' => 'Soil and fertiliser',   'icon' => 'shovel'],
        'watering'          => ['label' => 'Watering',              'icon' => 'droplet'],
        'disease_control'   => ['label' => 'Disease control',       'icon' => 'shield'],
        'structure_pruning' => ['label' => 'Structure and pruning', 'icon' => 'scissors'],
    ];
}

/**
 * The species name a plant's guide is written for, or null when the plant has none.
 * A species from our list gives its scientific name, so "Tomato" and "Solanum lycopersicum" share one guide;
 * a name typed by the member (custom_species) is used as it is.
 * Later the ML plant identifier may supply the name: only this function needs to change.
 */
function care_guide_species($plant)
{
    if ($plant['species_id'] !== null) {
        return $plant['scientific_name'];
    }
    $custom = trim($plant['custom_species'] ?? '');
    return $custom === '' ? null : $custom;
}

/**
 * The cache key for a species name: trimmed, lower case, single spaces.
 * "Tomato " and "tomato" give the same key, so they share one row of care_guides.
 */
function normalise_species($name)
{
    return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)));
}

/**
 * The saved guide for a species name: the care_guides row (species, model_used, created_at) with 'guide' holding the
 * five sections as key => text; null when there is none yet. A saved row missing any of the five sections counts as
 * no guide, so the card never shows half a guide.
 */
function care_guide_get($species)
{
    $stmt = db()->prepare('SELECT species, guide_json, model_used, created_at FROM care_guides WHERE species = :species');
    $stmt->execute(['species' => normalise_species($species)]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['guide'] = care_guide_clean(json_decode($row['guide_json'], true));
    return $row['guide'] === null ? null : $row;
}

/**
 * Keep exactly the five sections, each a non-empty piece of text, or return null when any is missing. Used for the
 * saved rows and for the LLM's answer before it is saved (an AI answer is checked like any other input).
 */
function care_guide_clean($guide)
{
    if (!is_array($guide)) {
        return null;
    }
    $clean = [];
    foreach (array_keys(care_guide_sections()) as $key) {
        $text = $guide[$key] ?? null;
        if (!is_string($text) || trim($text) === '') {
            return null;
        }
        $clean[$key] = trim($text);
    }
    return $clean;
}
