Feature: Encode past events
  In order to keep complete records of events that were never booked in advance
  As a Staff member or Admin
  I want to pick a past date on the booking calendar and encode the event, with staff entries approved by an admin

  Background:
    Given a suite "Deluxe Suite" with a regular rate of ₱2,500.00 per night

  Scenario: Staff encodes a past event to send it for admin approval
    Given I am signed in as a Staff member
    When I open the booking calendar and click "Deluxe Suite" on the day 5 days ago
    Then I see the warning "This date has already passed" for "Deluxe Suite" on that day
    And the warning tells me the entry needs admin approval
    When I continue
    Then the booking form opens for "Deluxe Suite" on that day and tells me the entry needs admin approval
    When I encode a 2-night stay for "Juan dela Cruz"
    And I confirm that it goes to an admin for approval
    Then I see the booking is "Pending" and awaiting admin approval
    And I see it was encoded by "Staff User"
    And the change history shows "Staff User" encoded this booking

  Scenario: Admin approves a staff-encoded past event to record it as completed
    Given "Staff User" encoded a past stay for "Juan dela Cruz" that awaits approval
    And I am signed in as an Admin
    Then the dashboard tells me 1 past event is awaiting my approval
    When I open the "Awaiting approval" bookings
    Then I see Juan dela Cruz's booking marked as a past event awaiting approval
    When I open the booking and approve it
    Then I see the booking is "Completed"
    And I see it was approved by "Admin User"
    And the change history shows "Admin User" approved this booking

  Scenario: Admin rejects a staff-encoded past event to remove it from the records
    Given "Staff User" encoded a past stay for "Juan dela Cruz" that awaits approval
    And I am signed in as an Admin
    When I open the booking and reject it with the reason "Duplicate entry"
    Then I see the past event was rejected and removed from the records
    And Juan dela Cruz's booking no longer appears among the bookings awaiting approval

  Scenario: Admin encodes a past event to record it as completed straight away
    Given I am signed in as an Admin
    When I open the booking calendar and click "Deluxe Suite" on the day 5 days ago
    Then the warning tells me the event will be recorded as Completed
    When I continue
    Then the booking form tells me the event will be recorded as Completed
    When I encode a 2-night stay for "Maria Santos"
    And I confirm that it is recorded as Completed under my name
    Then I see the booking is "Completed"
    And I see it was encoded by "Admin User" and approved by "Admin User"
    And I see no Approve or Reject buttons

  Scenario: Staff encodes a past event that clashes with an existing booking to see it blocked
    Given "Deluxe Suite" was already booked for a 2-night stay that started 5 days ago
    And I am signed in as a Staff member
    When I open the booking calendar and click "Deluxe Suite" on the day 5 days ago
    Then no past-date warning opens, because that day is taken
    When I click "Deluxe Suite" on the free day 6 days ago and continue
    And I encode a 3-night stay for "Pedro Reyes" that runs into the booked nights
    And I confirm that it goes to an admin for approval
    Then I am told the suite is not available for those dates
    And no booking is recorded for "Pedro Reyes"

  Scenario: Staff encodes a stay that has not ended yet to be told to book it from today
    Given I am signed in as a Staff member
    When I open the booking calendar, click "Deluxe Suite" yesterday and continue
    And I encode a 3-night stay for "Liza Cruz"
    And I confirm that it goes to an admin for approval
    Then I am told the stay has not ended yet and should be booked from today
    And no booking is recorded for "Liza Cruz"

  Scenario: Admin edits a past event to correct it with the change logged under their name
    Given "Staff User" encoded a past stay for "Juan" that awaits approval
    And I am signed in as an Admin
    When I edit the booking
    Then I see that changes to this past event are logged under my name
    And the status is shown read-only as "Pending"
    When I change the client name to "Juan dela Cruz" and save
    Then I see the client "Juan dela Cruz"
    And the booking is still "Pending"
    And the change history shows "Admin User" edited this booking with "Client name: Juan → Juan dela Cruz"

  Scenario: Staff opens a past event to see that only admins can edit it
    Given "Staff User" encoded a past stay for "Juan dela Cruz" that awaits approval
    And I am signed in as a Staff member
    When I open the booking
    Then I see no Edit button
    And I see "Only admins can edit past events."
    And I see no Approve or Reject buttons

  Scenario: Staff cancels the past-date warning to stay on the calendar
    Given I am signed in as a Staff member
    When I open the booking calendar and click "Deluxe Suite" on the day 5 days ago
    Then I see the warning "This date has already passed"
    When I cancel the warning
    Then the warning closes and I am still on the booking calendar
    And no booking is recorded
