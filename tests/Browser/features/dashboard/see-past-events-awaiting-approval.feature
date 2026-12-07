Feature: See past events awaiting approval
  In order to review staff-encoded past events without hunting for them
  As an Admin
  I want the dashboard to tell me how many past events wait for my approval

  Background:
    Given a suite "Deluxe Suite" with a regular rate of ₱2,500.00 per night
    And "Staff User" encoded a past stay for "Juan dela Cruz" that awaits approval

  Scenario: Admin opens the dashboard to review past events awaiting approval
    Given I am signed in as an Admin
    When I open the dashboard
    Then I see that 1 past event encoded by staff is awaiting my approval
    When I click the alert
    Then I see the "Awaiting approval (1)" bookings
    And Juan dela Cruz's booking is listed as a past event awaiting approval

  Scenario: Staff opens the dashboard to leave approvals to the admins
    Given I am signed in as a Staff member
    When I open the dashboard
    Then I see no alert about past events awaiting approval
