<?php

namespace App\Models;

/*

The original intention was to build a range of options 
using both single and mixed products (to a max of two types).

It then transpired that with a few amends, the mixed approach 
revealed any reasonable solo options, making the previous check 
redundant – so I've deactivated that, but left the code in place.

Once the options are built we then review them against (currently)
price and wastage, and supply a 'recommendation' for each 
– making it easily available for js. This may prove useful in the 
future for other criteria.

Potential issues
- I fear I've made a basic mistake in my understanding of conversions 
to cubic meters and therefore litres. The results appear too large to be useful, 
so I've hidden them for now.
- I suspect a 'cleansing' pass on this approach will reveal one or two inefficiencies 
and rounding errors, ultimately time got the better of me here.

*/

class Calc {

    private $project_length;
    private $project_width;
    private $project_depth;
    private $project_density;

    public $solutions;

    private $products = array(
        array(
            'weight' => 1000, // kg
            'cost' => 14000 // p
        ),
        array(
            'weight' => 600,
            'cost' => 9000
        ),
        array(
            'weight' => 25,
            'cost' => 400
        )
    );

    function __construct($project_length, $project_width, $project_depth, $project_density) {
        $this->project_length = $project_length;
        $this->project_width = $project_width;
        $this->project_depth = $project_depth;
        $this->project_density = $project_density;

        $this->solutions = array(
            'recommendations' => array(
                'by_cost' => array(
                    'cost' => 0
                ),
                'by_waste' => array(
                    'waste_percent' => (float) 0
                )
            ),
            'options' => array()
        );

        return $this->solutions();
    }

    function solutions() {
        $weight_required = $this->base_calc();
        $this->solutions['weight_required'] = round($weight_required, 2);

        $i = 0;
        foreach ($this->products as $product) {
            $calc = $weight_required / $product['weight'];
            $whole = floor($calc);
            $part = ( is_float($calc) ) ? $calc - ceil($calc) + 1 : 0;

            // $this->single_product($weight_required, $product, $whole, $part);
            $this->mixed_products__build($weight_required, $product, $whole, $part, ++$i === count($this->products));
            
        }

        $this->mixed_products__summarise($weight_required);
        $this->recommendations__build();

        echo json_encode($this->solutions);
        // echo '<pre>'; var_dump($this->solutions); echo '</pre>';

    }

    function recommendations__build() {

        $i = 0;
        foreach ($this->solutions['options'] as $solution) {

            if( $i == 0 || $solution['waste_percent'] < $this->solutions['recommendations']['by_waste']['waste_percent'] ) {
                $this->solutions['recommendations']['by_waste'] = $solution;
            }

            if( $i == 0 || round($solution['cost']) < $this->solutions['recommendations']['by_cost']['cost'] ) {
                $this->solutions['recommendations']['by_cost'] = $solution;
            }

            $i++;
        }

    }

    function mixed_products__summarise($weight_required) {

        $i = 0;
        foreach ($this->solutions['options'] as $solution) {
            if( array_key_exists('products', $solution) ) {
                
                $product_first = $solution['products'][0];
                $product_last = end($solution['products']);

                $this->solutions['options'][$i]['cost'] = $product_first['cost'] + $product_last['cost'];
                $this->solutions['options'][$i]['waste_weight'] = $product_last['waste_weight'];
                $this->solutions['options'][$i]['waste_percent'] = $product_last['waste_weight'] / ($product_last['weight'] * $product_last['qty']) * 100;

                if( count($solution['products']) > 1 ) {
                    $this->solutions['options'][$i]['packs_description'] = $product_first['qty'] . ' x ' . $product_first['weight'] . 'kg, ' . $product_last['qty'] . ' x ' . $product_last['weight'] . 'kg';
                } else {
                    $this->solutions['options'][$i]['packs_description'] = $product_first['qty'] . ' x ' . $product_first['weight'] . 'kg';
                }

            }
            $i++;
        }

    }

    function mixed_products__build($weight_required, $product, $whole, $part, $last_item) {

        $solution = array(
            'cost' => 0,
            'waste_weight' => 0,
            'waste_percent' => 0,
            'products' => array()
        );
        $solution_alt = array();

        if( $whole > 0 ) {

            // if last product, we need to include the part too
            $whole_rounded = ( $part > 0 && $last_item ) ? $whole + 1 : $whole;

            array_push($solution['products'], array(
                'weight' => $product['weight'],
                'qty' => $whole_rounded,
                'cost' => $whole_rounded * $product['cost'],
                'waste_weight' => $this->calc_waste_weight($product['weight'], $part)
            ));

        }

        if( $part > 0 ) {
            $weight_remaining = ceil($product['weight'] * $part);

            foreach ($this->products as $product_secondary) {

                if( $product['weight'] > $product_secondary['weight'] ) {

                    $whole = $this->calc_pack__whole($weight_remaining, $product_secondary['weight']);
                    $part = $this->calc_pack__part($weight_remaining, $product_secondary['weight']);

                    $whole_rounded = ( $part > 0 ) ? $whole + 1 : $whole;

                    // if this product alone can fulfill requirements, wipe the previous product from the order
                    if( ($product_secondary['weight'] * $whole_rounded) > $weight_required ) {
                        $solution['products'] = array();
                    }

                    $product_breakdown = array(
                        'weight' => $product_secondary['weight'],
                        'qty' => $whole_rounded,
                        'cost' => $whole_rounded * $product_secondary['cost'],
                        'waste_weight' => $this->calc_waste_weight($product_secondary['weight'], $part)
                    );

                    // to maintain two products only, we duplicate and override an existing 2nd product
                    if( count($solution['products']) >= 2 ) {
                        $solution_alt = $solution;
                        $solution_alt['products'][1] = $product_breakdown;

                    } else {
                        array_push($solution['products'], $product_breakdown);
                    }
                    
                }

            }

        }
        
        if( count($solution['products']) > 0 ) {
            array_push($this->solutions['options'], $solution);
        }

        if( ! empty($solution_alt) ) {
            array_push($this->solutions['options'], $solution_alt);
        }

    }

    function single_product($weight_required, $product, $whole, $part) {
        
        $whole_rounded = ( $part > 0 ) ? $whole + 1 : $whole;

        array_push($this->solutions['options'], array(
            'weight' => $product['weight'],
            'qty' => $whole_rounded,
            'cost' => $whole_rounded * $product['cost'],
            'waste_weight' => $this->calc_waste_weight($product['weight'], $part),
            'waste_percent' => $this->calc_waste_percentage($weight_required, $product['weight'], $part),
            'packs_description' => $whole_rounded . ' x ' . $product['weight'] . 'kg'
        ));

    }

    function calc_waste_percentage($weight_required, $product_weight, $part) {
        return $this->calc_waste_weight($product_weight, $part) / $product_weight * 100;
    }

    function calc_waste_weight($product_weight, $part) {
        return ( $part > 0 ) ? round($product_weight * (1 - $part)) : 0;
    }

    function calc_pack__whole($weight_required, $product_weight) {
        $calc = $weight_required / $product_weight;
        return intval( floor($calc) );
    }

    function calc_pack__part($weight_required, $product_weight) {
        $calc = $weight_required / $product_weight;

        return ( $this->is_decimal($calc) && $calc !== 0 ) ? $calc - ceil($calc) + 1 : 0;
    }

    function base_calc() {
        return $this->project_length * $this->project_width * $this->project_depth * $this->project_density / 1000;
    }

    function is_decimal($val) {
        return is_numeric($val) && floor($val) != $val;
    }

}