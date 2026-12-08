<?php

declare(strict_types=1);

namespace Rimba\Flow\Services;

use Rimba\Flow\Actions\CompleteWorkflow;
use Rimba\Flow\Actions\ExecuteTransition;
use Rimba\Flow\Models\WorkflowNodeInstance;

final readonly class WorkflowEngine
{
    public function __construct(
        private TransitionEvaluator $transitionEvaluator,
        private NodeActivationService $nodeActivationService,
    ) {}

    public function processNodeCompletion(
        WorkflowNodeInstance $nodeInstance,
    ): void {

        $transitions = $nodeInstance
            ->workflowNode
            ->outgoingTransitions;

        $matchedTransitions = collect();

        foreach ($transitions as $transition) {

            if (
                $this->transitionEvaluator->passes(
                    $transition,
                )
            ) {
                $matchedTransitions->push($transition);
            }
        }

        if ($matchedTransitions->isEmpty()) {

            app(CompleteWorkflow::class)
                ->execute($nodeInstance->workflowInstance);

            return;
        }

        foreach ($matchedTransitions as $matchedTransition) {

            app(ExecuteTransition::class)
                ->execute(
                    $nodeInstance->workflowInstance,
                    $matchedTransition,
                );

            $this->nodeActivationService
                ->activate(
                    $nodeInstance->workflowInstance,
                    $matchedTransition->toNode,
                );
        }
    }
}
