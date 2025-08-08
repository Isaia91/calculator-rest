<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\CalculatorService;
use App\DTO\CalculationRequest;
use App\DTO\CalculationResponse;
use App\DTO\OperationsResponse;
use App\DTO\ErrorResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;


#[Route('/api/calculator', name: 'api_calculator_')]
class CalculatorController extends AbstractController
{
    public function __construct(
        private CalculatorService $calculatorService,
        private SerializerInterface $serializer, // ← Injection du Serializer
        private ValidatorInterface $validator // ← Injection du Validator
    ) {}
    /**
     * Liste des opérations disponibles
     */
    #[Route('/operations', name: 'operations', methods: ['GET'])]
    public function getOperations(): JsonResponse
    {
        $operations = $this->calculatorService->getOperations();
        $response = new OperationsResponse($operations, true, 'Opérations disponibles');

        // Serializer : Object → JSON
        $json = $this->serializer->serialize($response, 'json');
        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }
    /**
     * Addition simple - GET /api/calculator/add/10/5
     */
    #[Route('/add/{a}/{b}', name: 'add_params', methods: ['GET'], requirements: ['a' => '\d+(\.\d+)?', 'b' => '\d+(\.\d+)?'])]
    public function addWithParams(float $a, float $b): JsonResponse
    {
        try {
            $result = $this->calculatorService->add($a, $b);
            $response = new CalculationResponse('add', $a, $b, $result);

            // Serializer : Object → JSON
            $json = $this->serializer->serialize($response, 'json');
            return new JsonResponse($json, Response::HTTP_OK, [], true);
        } catch (\Exception $e) {
            $errorResponse = new ErrorResponse($e->getMessage());
            $json = $this->serializer->serialize($errorResponse, 'json');
            return new JsonResponse($json, Response::HTTP_INTERNAL_SERVER_ERROR, [], true);
        }
    }
    /**
     * Soustraction avec paramètres d'URL - GET /api/calculator/substract/20/8
     */
#[Route('/substract/{a}/{b}', name: 'substract_params', methods: ['GET'], requirements: ['a' => '\d+(\.\d+)?', 'b' => '\d+(\.\d+)?'])]
public function substractWithParams(float $a, float $b): JsonResponse
{
    try {
        $result = $this->calculatorService->substract($a, $b);
        $response = new CalculationResponse('substract', $a, $b, $result);

        // Serializer : Object → JSON
        $json = $this->serializer->serialize($response, 'json');
        return new JsonResponse($json, Response::HTTP_OK, [], true);
    } catch (\Exception $e) {
        $errorResponse = new ErrorResponse($e->getMessage());
        $json = $this->serializer->serialize($errorResponse, 'json');
        return new JsonResponse($json, Response::HTTP_INTERNAL_SERVER_ERROR, [], true);
    }
}
    /**
     * Multiplication avec paramètres d'URL - GET /api/calculator/multiply/7/6
     */
    #[Route('/multiply/{a}/{b}', name: 'multiply_params', methods: ['GET'], requirements: ['a' => '\d+(\.\d+)?', 'b' => '\d+(\.\d+)?'])]
    public function multiplyWithParams(float $a, float $b): JsonResponse
    {
        try {
            $result = $this->calculatorService->multiply($a, $b);
            $response = new CalculationResponse('multiply', $a, $b, $result);

            // Serializer : Object → JSON
            $json = $this->serializer->serialize($response, 'json');
            return new JsonResponse($json, Response::HTTP_OK, [], true);
        } catch (\Exception $e) {
            $errorResponse = new ErrorResponse($e->getMessage());
            $json = $this->serializer->serialize($errorResponse, 'json');
            return new JsonResponse($json, Response::HTTP_INTERNAL_SERVER_ERROR, [], true);
        }
    }
    /**
     * Calcul avec query parameters - GET
    /api/calculator/calculate?operation=add&a=10&b=5
     */
    #[Route('/calculate', name: 'calculate_get', methods: ['GET'])]
    #[Route('/calculate', name: 'calculate_get', methods: ['GET'])]
    public function calculateGet(Request $request): JsonResponse
    {
        $operation = $request->query->get('operation', '');

        // Récupérer les valeurs "brutes" (sans cast)
        $aRaw = $request->query->get('a', null);
        $bRaw = $request->query->get('b', null);

        // Vérifier que le paramètre operation est présent
        if ($operation === '') { //si empty le 0 est considéré comme une valeur vide
            $errorResponse = new ErrorResponse(
                'Paramètre operation manquant',
                array_keys($this->calculatorService->getOperations())
            );
            $json = $this->serializer->serialize($errorResponse, 'json');
            return new JsonResponse($json, Response::HTTP_BAD_REQUEST, [], true);
        }

        // Vérifier que les paramètres a et b sont présents
        if ($aRaw === null || $bRaw === null) {
            $errorResponse = new ErrorResponse(
                'Paramètres a et b sont requis',
                array_keys($this->calculatorService->getOperations())
            );
            $json = $this->serializer->serialize($errorResponse, 'json');
            return new JsonResponse($json, Response::HTTP_BAD_REQUEST, [], true);
        }

        // Vérifier que les paramètres a et b sont des nombres
        if (!is_numeric($aRaw) || !is_numeric($bRaw)) {
            $errorResponse = new ErrorResponse(
                'Paramètres a et b doivent être des nombres',
                array_keys($this->calculatorService->getOperations())
            );
            $json = $this->serializer->serialize($errorResponse, 'json');
            return new JsonResponse($json, Response::HTTP_BAD_REQUEST, [], true);
        }

        // Convertir les valeurs en float
        $a = (float) $aRaw;
        $b = (float) $bRaw;

        if (!in_array($operation, ['add', 'substract', 'multiply'], true)) {
            $errorResponse = new ErrorResponse(
                "Opération '$operation' non supportée",
                array_keys($this->calculatorService->getOperations())
            );
            $json = $this->serializer->serialize($errorResponse, 'json');
            return new JsonResponse($json, Response::HTTP_BAD_REQUEST, [], true);
        }

        try {
            $result = match ($operation) {
                'add' => $this->calculatorService->add($a, $b),
                'substract' => $this->calculatorService->substract($a, $b),
                'multiply' => $this->calculatorService->multiply($a, $b),
            };

            $response = new CalculationResponse($operation, $a, $b, $result);
            $json = $this->serializer->serialize($response, 'json');
            return new JsonResponse($json, Response::HTTP_OK, [], true);

        } catch (\Exception $e) {
            $errorResponse = new ErrorResponse($e->getMessage());
            $json = $this->serializer->serialize($errorResponse, 'json');
            return new JsonResponse($json, Response::HTTP_INTERNAL_SERVER_ERROR, [], true);
        }
    }

    /**
     * Calcul avec JSON POST - POST /api/calculator/calculate
     * ✨ UTILISATION COMPLÈTE DU SERIALIZER ✨
     */
    #[Route('/calculate', name: 'calculate_post', methods: ['POST'])]
    public function calculatePost(Request $request): JsonResponse
    {
        try {
            // 🎯 Serializer : JSON → Object (Désérialisation)
            $calculationRequest = $this->serializer->deserialize(
                $request->getContent(),
                CalculationRequest::class,
                'json'
            );
            // 🎯 Validation automatique
            $errors = $this->validator->validate($calculationRequest);
            if (count($errors) > 0) {
                $errorDetails = [];
                foreach ($errors as $error) {
                    $errorDetails[] = [
                        'property' => $error->getPropertyPath(),
                        'message' => $error->getMessage(),
                        'invalidValue' => $error->getInvalidValue()
                    ];
                }
                $errorResponse = new ErrorResponse(
                    'Données de requête invalides',
                    array_keys($this->calculatorService->getOperations()),
                    $errorDetails
                );

                $json = $this->serializer->serialize($errorResponse, 'json');
                return new JsonResponse($json, Response::HTTP_BAD_REQUEST, [], true);
            }
            // 🎯 Calcul métier
            if ($calculationRequest->operation === 'add') {
                    $result = $this->calculatorService->add($calculationRequest->a, $calculationRequest->b);
            } elseif ($calculationRequest->operation === 'substract') {
                    $result = $this->calculatorService->substract($calculationRequest->a, $calculationRequest->b);
            } elseif ($calculationRequest->operation === 'multiply') {
                    $result = $this->calculatorService->multiply($calculationRequest->a, $calculationRequest->b);
            } else {
                throw new \InvalidArgumentException("Opération non définie : {$calculationRequest->operation}");
            }

            $response = new CalculationResponse(
                $calculationRequest->operation,
                $calculationRequest->a,
                $calculationRequest->b,
                $result
            );

            // 🎯 Serializer : Object → JSON (Sérialisation)
            $json = $this->serializer->serialize($response, 'json');
            return new JsonResponse($json, Response::HTTP_CREATED, [], true);
        } catch (\Symfony\Component\Serializer\Exception\NotEncodableValueException $e)
        {
            // Gestion erreur JSON invalide
            $errorResponse = new ErrorResponse('JSON invalide: ' . $e->getMessage());
            $json = $this->serializer->serialize($errorResponse, 'json');
            return new JsonResponse($json, Response::HTTP_BAD_REQUEST, [], true);
        } catch (\Exception $e) {
            $errorResponse = new ErrorResponse('Erreur serveur: ' . $e->getMessage());
            $json = $this->serializer->serialize($errorResponse, 'json');
            return new JsonResponse($json, Response::HTTP_INTERNAL_SERVER_ERROR, [],
                true);
        }
    }
}
?>
