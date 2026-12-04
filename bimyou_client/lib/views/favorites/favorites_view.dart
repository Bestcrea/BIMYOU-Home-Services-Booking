import 'package:flutter/material.dart';

import '../../helper/client_nav.dart';
import '../../shared/favorites/favorites_hub_view.dart';

/// "My favourites": services, professionals, listings and agents, kept on the
/// account (the same favourites the website shows).
class FavoritesView extends StatelessWidget {
  const FavoritesView({super.key});

  @override
  Widget build(BuildContext context) => FavoritesHubView(nav: clientNav);
}
