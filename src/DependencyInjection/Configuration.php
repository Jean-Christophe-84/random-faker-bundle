<?php

declare(strict_types=1);

namespace RandomFakerBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('random_faker');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('locale')
                    ->defaultValue('fr_FR')
                    ->cannotBeEmpty()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
