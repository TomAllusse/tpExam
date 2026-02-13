<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\UserRepository;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class UserController extends AbstractController
{
    private string $salt = "c02d8e6211ef7dc5af42085cbb323a122b76905ac098467ea1f85465ec14429d";

    public function __construct(private UserRepository $userRepository) {}

    #[Route('/api/register', name: 'app_auth_register', methods: ['POST'])]
    public function register(Request $request, EntityManagerInterface $entityManager): Response
    {

        $data = json_decode($request->getContent(), true); 

        if (!$data) { 
            return $this->json(["status" => "error", "message" => "Invalid JSON data"]);
        }

        $newUser = new User(); 
        
        $newUser->setEmail($data['email']); 
        $newUser->setPassword(md5($data['password'] . $this->salt));
        $newUser->setPseudoMinecraft($data['pseudoMinecraft']);
        $newUser->setDateInscription(new \DateTime());


        $token = md5(uniqid() . $data['email'] . $data['pseudoMinecraft'] . time()); 
        $newUser->setUuidMinecraft($token);

        $entityManager->persist($newUser); 
        $entityManager->flush();

        return $this->json([ 
            'status' => 'ok',
            'message' => 'Registration successful',
            'result' => [ 'userId' => $newUser->getId(), 'email' => $newUser->getEmail(), 'pseudoMinecraft' => $newUser->getPseudoMinecraft(), 'uuidMinecraft' => $newUser->getUuidMinecraft() ]
        ]);
    }

    #[Route('/api/login', name: 'app_auth_login', methods: ['POST'])]
    public function login(Request $request): Response
    {

        $data = json_decode($request->getContent(), true); 

        if (!$data) { 
            return $this->json(["status" => "error", "message" => "Invalid JSON data"]);
        }

        if(isset($data['email'])) {
            $user = $this->userRepository->findOneBy(['email' => $data['email']]);
        } else if(isset($data['pseudoMinecraft'])) {
            $user = $this->userRepository->findOneBy(['pseudoMinecraft' => $data['pseudoMinecraft']]);
        } else {
            return $this->json(["status" => "error", "message" => "Email or pseudoMinecraft is required"]);
        }
        
        if (!$user) {
            return $this->json(["status" => "error", "message" => "User not found"]);
        }

        if ($user->getPassword() !== md5($data['password'] . $this->salt)) {
            return $this->json(["status" => "error", "message" => "Invalid password"]);
        } else {
            return $this->json([ 
                'status' => 'ok',
                'message' => 'Login successful',
                'result' => [ 'userId' => $user->getId(), 'email' => $user->getEmail(), 'pseudoMinecraft' => $user->getPseudoMinecraft(), 'uuidMinecraft' => $user->getUuidMinecraft() ]
            ]);
        }
    }

    #[Route('/api/me', name: 'app_auth_me', methods: ['GET'])]
    public function information(Request $request): Response {
        $UuidMinecraft = $request->headers->get('Authorization'); 
        if (!$UuidMinecraft) { 
            return $this->json(["status" => "error", "message" => "UuidMinecraft not provided"]); 
        } 

        $UuidMinecraft = substr($UuidMinecraft, 7); // Enleve le prefix 'Bearer '
        
        $user = $this->userRepository->findOneBy(['UuidMinecraft' => $UuidMinecraft]); 
        
        if (!$user) { 
            return $this->json(["status" => "error", "message" => "Invalid UuidMinecraft"]); 
        } 
        
        return $this->json([ 
            'status' => 'ok', 
            'message' => 'UuidMinecraft is valid',
            'result' => [ 'userId' => $user->getId(), 'email' => $user->getEmail(), 'pseudoMinecraft' => $user->getPseudoMinecraft(), 'uuidMinecraft' => $user->getUuidMinecraft() ]
        ]);
    }

    #[Route('/api/me', name: 'app_auth_me_update', methods: ['PUT'])]
    public function profileUpdate(Request $request, EntityManagerInterface $entityManager): Response {
                
        $data = json_decode($request->getContent(), true); 

        if (!$data) { 
            return $this->json(["status" => "error", "message" => "Invalid JSON data"]);
        }

        $UuidMinecraft = $request->headers->get('Authorization'); 
        if (!$UuidMinecraft) { 
            return $this->json(["status" => "error", "message" => "UuidMinecraft not provided"]); 
        } 

        $UuidMinecraft = substr($UuidMinecraft, 7); // Enleve le prefix 'Bearer '
        
        $user = $this->userRepository->findOneBy(['UuidMinecraft' => $UuidMinecraft]); 

        $user->setPseudoMinecraft($data['pseudoMinecraft']);

        $entityManager->persist($user); 
        $entityManager->flush();
        
        if (!$user) { 
            return $this->json(["status" => "error", "message" => "Invalid UuidMinecraft"]); 
        } 
        
        return $this->json([ 
            'status' => 'ok', 
            'message' => 'UuidMinecraft is valid',
            'result' => [ 'userId' => $user->getId(), 'email' => $user->getEmail(), 'pseudoMinecraft' => $user->getPseudoMinecraft(), 'uuidMinecraft' => $user->getUuidMinecraft() ]
        ]);
    }
}
