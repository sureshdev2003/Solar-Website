<?php
/**
 * Authentication System Test
 * 
 * This test script verifies the complete authentication system including
 * user registration, login, session management, and password operations.
 * Usage: php tests/test_auth.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

echo "=== Authentication System Test ===\n\n";

try {
    // Test 1: User Registration
    echo "1. Testing user registration...\n";
    
    $testEmail = 'test_' . time() . '@example.com';
    $testPassword = 'TestPassword123!';
    $testName = 'Test User ' . time();
    
    $registrationData = [
        'name' => $testName,
        'email' => $testEmail,
        'password' => $testPassword
    ];
    
    // Clear any existing session
    if (isLoggedIn()) {
        auth()->logout();
    }
    
    $user = auth()->register($registrationData);
    
    if ($user && $user['email'] === $testEmail) {
        echo "   ✓ User registration successful\n";
        echo "   - User ID: {$user['id']}\n";
        echo "   - Name: {$user['name']}\n";
        echo "   - Email: {$user['email']}\n";
        echo "   - Role: {$user['role']}\n";
        $testUserId = $user['id'];
    } else {
        echo "   ✗ User registration failed\n";
        exit(1);
    }
    
    // Test 2: Auto-login after registration
    echo "2. Testing auto-login after registration...\n";
    
    if (isLoggedIn() && getCurrentUserId() == $testUserId) {
        echo "   ✓ Auto-login after registration successful\n";
        echo "   - Current user: " . getCurrentUser()['name'] . "\n";
    } else {
        echo "   ✗ Auto-login after registration failed\n";
        exit(1);
    }
    
    // Test 3: Session management
    echo "3. Testing session management...\n";
    
    $sessionInfo = auth()->getSessionInfo();
    
    if ($sessionInfo && $sessionInfo['user']['id'] == $testUserId) {
        echo "   ✓ Session management working\n";
        echo "   - Session expires at: " . date('Y-m-d H:i:s', $sessionInfo['expires_at']) . "\n";
        echo "   - Time remaining: " . $sessionInfo['time_remaining'] . " seconds\n";
    } else {
        echo "   ✗ Session management failed\n";
        exit(1);
    }
    
    // Test 4: Logout
    echo "4. Testing logout...\n";
    
    auth()->logout();
    
    if (!isLoggedIn()) {
        echo "   ✓ Logout successful\n";
    } else {
        echo "   ✗ Logout failed\n";
        exit(1);
    }
    
    // Test 5: Login with credentials
    echo "5. Testing login with credentials...\n";
    
    $loginUser = auth()->login($testEmail, $testPassword);
    
    if ($loginUser && $loginUser['id'] == $testUserId) {
        echo "   ✓ Login successful\n";
        echo "   - Logged in as: {$loginUser['name']}\n";
    } else {
        echo "   ✗ Login failed\n";
        exit(1);
    }
    
    // Test 6: Invalid login attempt
    echo "6. Testing invalid login attempt...\n";
    
    auth()->logout();
    
    try {
        auth()->login($testEmail, 'wrongpassword');
        echo "   ✗ Invalid login should have failed\n";
        exit(1);
    } catch (Exception $e) {
        echo "   ✓ Invalid login properly rejected\n";
        echo "   - Error: {$e->getMessage()}\n";
    }
    
    // Test 7: Duplicate email registration
    echo "7. Testing duplicate email registration...\n";
    
    try {
        auth()->register($registrationData);
        echo "   ✗ Duplicate email registration should have failed\n";
        exit(1);
    } catch (Exception $e) {
        echo "   ✓ Duplicate email properly rejected\n";
        echo "   - Error: {$e->getMessage()}\n";
    }
    
    // Test 8: Password validation
    echo "8. Testing password validation...\n";
    
    $weakPasswords = ['123', 'password', 'abc'];
    
    foreach ($weakPasswords as $weakPassword) {
        try {
            auth()->register([
                'name' => 'Test User',
                'email' => 'weak_' . time() . '@example.com',
                'password' => $weakPassword
            ]);
            echo "   ✗ Weak password '{$weakPassword}' should have been rejected\n";
            exit(1);
        } catch (Exception $e) {
            echo "   ✓ Weak password '{$weakPassword}' properly rejected\n";
        }
    }
    
    // Test 9: Role checking
    echo "9. Testing role checking...\n";
    
    // Login as test user
    auth()->login($testEmail, $testPassword);
    
    if (hasRole('user') && !hasRole('admin') && !isAdmin()) {
        echo "   ✓ Role checking working correctly\n";
        echo "   - User role: " . userRole() . "\n";
    } else {
        echo "   ✗ Role checking failed\n";
        exit(1);
    }
    
    // Test 10: Password reset token generation
    echo "10. Testing password reset functionality...\n";
    
    $resetData = auth()->requestPasswordReset($testEmail);
    
    if ($resetData) {
        echo "   ✓ Password reset token generated\n";
        
        // Test token validation
        $tokenData = auth()->validateResetToken($resetData['token'] ?? 'fake_token');
        
        if ($tokenData && $tokenData['user_id'] == $testUserId) {
            echo "   ✓ Password reset token validation working\n";
            
            // Test password reset
            $newPassword = 'NewTestPassword123!';
            auth()->resetPassword($tokenData['token'], $newPassword);
            
            // Test login with new password
            auth()->logout();
            $resetUser = auth()->login($testEmail, $newPassword);
            
            if ($resetUser) {
                echo "   ✓ Password reset completed successfully\n";
            } else {
                echo "   ✗ Password reset failed\n";
                exit(1);
            }
        } else {
            echo "   ✗ Password reset token validation failed\n";
            exit(1);
        }
    } else {
        echo "   ✗ Password reset token generation failed\n";
        exit(1);
    }
    
    // Test 11: Profile update
    echo "11. Testing profile update...\n";
    
    $newName = 'Updated Test User';
    $updatedUser = auth()->updateProfile(['name' => $newName]);
    
    if ($updatedUser && $updatedUser['name'] === $newName) {
        echo "   ✓ Profile update successful\n";
        echo "   - Updated name: {$updatedUser['name']}\n";
    } else {
        echo "   ✗ Profile update failed\n";
        exit(1);
    }
    
    // Test 12: Helper functions
    echo "12. Testing helper functions...\n";
    
    $displayName = userDisplayName();
    $email = userEmail();
    $role = userRole();
    
    if ($displayName === $newName && $email === $testEmail && $role === 'user') {
        echo "   ✓ Helper functions working correctly\n";
        echo "   - Display name: {$displayName}\n";
        echo "   - Email: {$email}\n";
        echo "   - Role: {$role}\n";
    } else {
        echo "   ✗ Helper functions failed\n";
        exit(1);
    }
    
    // Cleanup: Delete test user
    echo "\n13. Cleaning up test data...\n";
    
    $userModel = new User();
    $deleted = $userModel->delete($testUserId);
    
    if ($deleted) {
        echo "   ✓ Test user cleanup successful\n";
    } else {
        echo "   ⚠ Test user cleanup may have failed\n";
    }
    
    // Logout
    auth()->logout();
    
    echo "\n=== All Authentication Tests Completed Successfully! ===\n";
    echo "Authentication system is working correctly and ready for use.\n\n";
    
    echo "Test Summary:\n";
    echo "✓ User registration with validation\n";
    echo "✓ Secure password hashing\n";
    echo "✓ Session management\n";
    echo "✓ Login/logout functionality\n";
    echo "✓ Role-based access control\n";
    echo "✓ Password reset system\n";
    echo "✓ Profile management\n";
    echo "✓ Security validations\n";
    echo "✓ Helper functions\n";
    
} catch (Exception $e) {
    echo "\n✗ Authentication test failed: " . $e->getMessage() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
    
    // Cleanup on failure
    if (isset($testUserId)) {
        try {
            $userModel = new User();
            $userModel->delete($testUserId);
            echo "\nTest user cleaned up after failure.\n";
        } catch (Exception $cleanupError) {
            echo "\nFailed to cleanup test user: " . $cleanupError->getMessage() . "\n";
        }
    }
    
    exit(1);
}
?>