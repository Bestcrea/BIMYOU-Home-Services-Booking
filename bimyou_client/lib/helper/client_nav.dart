import '../shared/shared_nav.dart';
import '../views/discovery/tradesperson_profile_view.dart';
import '../views/properties/property_detail_view.dart';
import 'package:flutter/material.dart';

/// How the shared screens (favourites hub, agents, chat) open the client
/// screens: a professional's page and a listing's page.
final SharedNav clientNav = SharedNav(
  openProfessional: (BuildContext context, int userId) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => TradespersonProfileView(userId: userId),
      ),
    );
  },
  openProperty: (BuildContext context, int propertyId) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => PropertyDetailView(propertyId: propertyId),
      ),
    );
  },
);
