<?php

namespace App\Controller;

use App\Form\ClientType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class ClientController extends AbstractController
{
    private const API_BASE_URL = 'https://docmanager.ddev.site/api';

    public function __construct(private readonly HttpClientInterface $httpClient)
    {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function home(): Response
    {
        return $this->redirectToRoute('app_client_index');
    }

    #[Route('/clients', name: 'app_client_index', methods: ['GET'])]
    public function index(): Response
    {
        $debugInfo = [];
        
        try {
            $debugInfo[] = "Connecting to API: " . self::API_BASE_URL . '/clients';
            
            $response = $this->httpClient->request('GET', self::API_BASE_URL . '/clients', [
                'verify_peer' => false,
                'verify_host' => false,
            ]);
            
            // Debug API response
            $statusCode = $response->getStatusCode();
            $contentType = $response->getHeaders()['content-type'][0] ?? 'unknown';
            $content = $response->getContent();
            
            $debugInfo[] = "Status code: $statusCode";
            $debugInfo[] = "Content type: $contentType";
            $debugInfo[] = "Response content (first 500 chars): " . substr($content, 0, 500);
            
            if ($statusCode !== 200) {
                throw new \Exception("API returned status code $statusCode: $content");
            }
            
            // API Platform returns JSON-LD format (application/ld+json)
            $data = $response->toArray();
            
            // Check if we have member which contains the clients array (without hydra prefix)
            if (isset($data['member']) && is_array($data['member'])) {
                $clients = $data['member'];
            } elseif (isset($data['hydra:member']) && is_array($data['hydra:member'])) {
                $clients = $data['hydra:member'];
            } else {
                throw new \Exception("API returned unexpected data format: " . print_r($data, true));
            }
            
            $debugInfo[] = "Found " . count($clients) . " clients";
        } catch (\Exception $e) {
            $debugInfo[] = "Exception: " . $e->getMessage();
            $debugInfo[] = "Stack trace: " . $e->getTraceAsString();
            $this->addFlash('error', 'Failed to load clients: ' . $e->getMessage());
            $clients = [];
        }



        return $this->render('client/index.html.twig', [
            'clients' => $clients,
        ]);
    }

    #[Route('/new', name: 'app_client_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $form = $this->createForm(ClientType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $clientData = $form->getData();
            
            $debugInfo = [];
            $debugInfo[] = "Submitting client data: " . print_r($clientData, true);
            
            try {
                $debugInfo[] = "Sending POST request to: " . self::API_BASE_URL . '/clients';
                
                $response = $this->httpClient->request('POST', self::API_BASE_URL . '/clients', [
                    'headers' => [
                        'Content-Type' => 'application/ld+json',
                        'Accept' => 'application/ld+json',
                    ],
                    'body' => json_encode($clientData),
                    'verify_peer' => false,
                    'verify_host' => false,
                ]);

                $statusCode = $response->getStatusCode();
                $contentType = $response->getHeaders()['content-type'][0] ?? 'unknown';
                $content = $response->getContent();
                
                $debugInfo[] = "Status code: $statusCode";
                $debugInfo[] = "Content type: $contentType";
                $debugInfo[] = "Response content: $content";

                if ($response->getStatusCode() === 201) {
                    $this->addFlash('success', 'Client created successfully.');
                    $client = $response->toArray();
                    
                    return $this->redirectToRoute('app_client_show', ['id' => $client['id']]);
                }

                $this->addFlash('error', 'Failed to create client: HTTP ' . $response->getStatusCode());
            } catch (\Exception $e) {
                $debugInfo[] = "Exception: " . $e->getMessage();
                $debugInfo[] = "Stack trace: " . $e->getTraceAsString();
                $this->addFlash('error', 'Failed to create client: ' . $e->getMessage());
            }
            
            $this->addFlash('debug', implode("\n", $debugInfo));
        }

        return $this->render('client/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_client_show', methods: ['GET'])]
    public function show(int $id): Response
    {
        try {
            $response = $this->httpClient->request('GET', self::API_BASE_URL . '/clients/' . $id, [
                'verify_peer' => false,
                'verify_host' => false,
            ]);
            $client = $response->toArray();
        } catch (\Exception $e) {
            $this->addFlash('error', 'Failed to load client: ' . $e->getMessage());
            return $this->redirectToRoute('app_client_index');
        }

        return $this->render('client/show.html.twig', [
            'client' => $client,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_client_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, int $id): Response
    {
        try {
            $response = $this->httpClient->request('GET', self::API_BASE_URL . '/clients/' . $id, [
                'verify_peer' => false,
                'verify_host' => false,
            ]);
            $client = $response->toArray();
        } catch (\Exception $e) {
            $this->addFlash('error', 'Failed to load client: ' . $e->getMessage());
            return $this->redirectToRoute('app_client_index');
        }

        $form = $this->createForm(ClientType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $clientData = $form->getData();
            
            try {
                $response = $this->httpClient->request('PUT', self::API_BASE_URL . '/clients/' . $id, [
                    'headers' => [
                        'Content-Type' => 'application/ld+json',
                        'Accept' => 'application/ld+json',
                    ],
                    'body' => json_encode($clientData),
                    'verify_peer' => false,
                    'verify_host' => false,
                ]);

                if ($response->getStatusCode() === 200) {
                    $this->addFlash('success', 'Client updated successfully.');
                    $client = $response->toArray();
                    
                    return $this->redirectToRoute('app_client_show', ['id' => $client['id']]);
                }

                $this->addFlash('error', 'Failed to update client: HTTP ' . $response->getStatusCode());
            } catch (\Exception $e) {
                $this->addFlash('error', 'Failed to update client: ' . $e->getMessage());
            }
        }

        return $this->render('client/edit.html.twig', [
            'form' => $form,
            'client' => $client,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_client_delete', methods: ['POST'])]
    public function delete(Request $request, int $id): Response
    {
        if ($this->isCsrfTokenValid('delete-client-' . $id, $request->request->get('_token'))) {
            try {
                $response = $this->httpClient->request('DELETE', self::API_BASE_URL . '/clients/' . $id, [
                    'verify_peer' => false,
                    'verify_host' => false,
                ]);
                
                if ($response->getStatusCode() === 204) {
                    $this->addFlash('success', 'Client deleted successfully.');
                } else {
                    $this->addFlash('error', 'Failed to delete client: HTTP ' . $response->getStatusCode());
                }
            } catch (\Exception $e) {
                $this->addFlash('error', 'Failed to delete client: ' . $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_client_index');
    }
}
